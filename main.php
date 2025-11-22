<?php
$GLOBALS['LOG_LEVEL'] = 'INFO';
init($argv);
// Include bootstrap and necessary libraries
require_once __DIR__ . '/bootstrap.php';
require_once LIB_DIR . "/includes.php";

use CliffReporting\GitLogGenerator;
use CliffReporting\CliffReportGenerator;
use CliffReporting\HtmlPostProcessor;

main();

function init($argv): void
{
    // Parse command line arguments
    if (count($argv) === 1) {
        // No arguments provided, show usage
        showUsage($argv[0]);
    }

    $options = parseArguments($argv);
    $GLOBALS['targetDir'] = $options['target'];
    $GLOBALS['startDate'] = $options['start'];
    $GLOBALS['endDate'] = $options['end'];
    $GLOBALS['year'] = $options['year'] ?? null;
    $GLOBALS['BRANCH'] = $options['branch'];
    $GLOBALS['project'] = ucfirst(basename($GLOBALS['targetDir']));
    $GLOBALS['pwd'] = getcwd();
    $GLOBALS['confDir'] = "{$GLOBALS['pwd']}/conf";
    $GLOBALS['reportRoot'] = "{$GLOBALS['pwd']}/reports";
}

/**
 * Display usage information
 */
function showUsage(string $scriptName): void
{
    echo "Usage: $scriptName [OPTIONS]\n";
    echo "Generate changelog report for a project.\n\n";
    echo "Options:\n";
    echo "  -t, --target DIR     Target directory containing the project source code (REQUIRED)\n";
    echo "  -s, --start DATE     Start date (YYYY-MM-DD format)\n";
    echo "  -e, --end DATE       End date (YYYY-MM-DD format)\n";
    echo "  -y, --year YEAR      Year (YYYY) generate monthly reports for the specified year\n";
    echo "  -b, --branch BRANCH  Git branch to use (default: main)\n";
    echo "  -d, --debug          Enable debug logging\n";
    echo "  -h, --help           Show this help message\n\n";
    echo "Examples:\n";
    echo "  $scriptName -t /path/to/project -s 2025-10-01 -e 2025-10-31\n";
    echo "  $scriptName --target /path/to/project --start 2025-10-01 --end 2025-10-31\n";
    echo "  $scriptName -t /path/to/project (uses previous month dates)\n";
    echo "  $scriptName -t /path/to/project -b develop\n";
    echo "  $scriptName -t /path/to/project -y 2025 (generate monthly reports for the year 2025)\n";
    exit(0);
}

/**
 * Parse command line arguments
 */
function parseArguments(array $argv): array
{
    $options = [
        'target' => '',
        'start' => null,
        'end' => null,
        'branch' => 'main'
    ];

    // Skip script name
    $i = 1; 
    // Loop through arguments
    while ($i < count($argv)) {
        $arg = $argv[$i];

        switch ($arg) {
            case '-t':
            case '--target':
                if (!isset($argv[$i + 1])) {
                    echo "Error: --target requires a directory path\n";
                    showUsage($argv[0]);
                }
                $options['target'] = $argv[$i + 1];
                $i += 2;
                break;

            case '-s':
            case '--start':
                if (!isset($argv[$i + 1])) {
                    echo "Error: --start requires a date (YYYY-MM-DD)\n";
                    showUsage($argv[0]);
                }
                $options['start'] = $argv[$i + 1];
                $i += 2;
                break;

            case '-e':
            case '--end':
                if (!isset($argv[$i + 1])) {
                    echo "Error: --end requires a date (YYYY-MM-DD)\n";
                    showUsage($argv[0]);
                }
                $options['end'] = $argv[$i + 1];
                $i += 2;
                break;
            case '-y':
            case '--year':
                if (!isset($argv[$i + 1])) {
                    echo "Error: --year requires a year (YYYY)\n";
                    showUsage($argv[0]);
                }
                $options['year'] = $argv[$i + 1];
                $i += 2;
                break;
            case '-b':
            case '--branch':
                if (!isset($argv[$i + 1])) {
                    echo "Error: --branch requires a branch name\n";
                    showUsage($argv[0]);
                }
                $options['branch'] = $argv[$i + 1];
                $i += 2;
                break;
            case '-d':
            case '--debug':
                $GLOBALS['LOG_LEVEL'] = 'DEBUG';
                $i++;
                break;
            case '-h':
            case '--help':
                showUsage($argv[0]);
                break;

            default:
                echo "Error: Unknown option '$arg'\n";
                showUsage($argv[0]);
        }
    }

    // Validate required arguments
    if (empty($options['target'])) {
        echo "Error: Target directory is required. Use -t or --target to specify the project directory.\n";
        showUsage($argv[0]);
    }

    return $options;
}


/**
 * Main function to generate reports
 */
function main(): void
{
    // If year is specified, generate monthly reports for that year
    if ($GLOBALS['year']) {
        // Generate monthly reports for the specified year
        $currentYear = (int)date('Y');
        $currentMonth = (int)date('n'); // 1-12
        $targetYear = (int)$GLOBALS['year'];

        // Set max month based on current year
        $maxMonth = ($targetYear == $currentYear) ? $currentMonth : 12;

        // Loop through each month and generate report
        for ($month = 1; $month <= $maxMonth; $month++) {
            $firstDay = new DateTime(sprintf('%04d-%02d-01', $targetYear, $month));
            $lastDay = (clone $firstDay)->modify('last day of this month');

            // For the current month of current year, use current date as end date
            if ($targetYear == $currentYear && $month == $currentMonth) {
                $lastDay = new DateTime('now');
            }
            // Generate report for the month
            generateMonthlyReport($firstDay->format('Y-m-d'), $lastDay->format('Y-m-d'));
        }
        exit(0);
    } else {
        // Generate report for specified or previous month
        $startDate = $GLOBALS['startDate'];
        $endDate = $GLOBALS['endDate'];
        generateMonthlyReport($startDate, $endDate);
        exit(0);
    }
}

/**
 * Generate monthly report for given month
 */
function generateMonthlyReport(?string $startDate = null, ?string $endDate = null): void
{
    $GLOBALS['folderDate'] = '';
    // Date calculation
    if ($startDate) {
        // If start date is provided, use it
        $firstDayPrevMonth = new DateTime($startDate);
        // if the start date is in the future, log it and exit
        if ($firstDayPrevMonth > new DateTime('now')) {
            logger("Error: Start date " . $startDate . " is in the future.\n", "ERROR");
            echo "Error: Start date " . $startDate . " is in the future.\n";
            exit(1);
        }

        if ($endDate) {
            // If both start and end dates are provided
            $lastDayPrevMonth = new DateTime($endDate);
        } else {
            // If only start date is provided, use today's date
            $lastDayPrevMonth = new DateTime('now');
        }
    } else {
        // Default behavior: use previous month
        $now = new DateTime('now');
        $firstDayPrevMonth = (clone $now)->modify('first day of last month');
        $lastDayPrevMonth = (clone $firstDayPrevMonth)->modify('last day of this month');
    }

    // If last day is in the future, set it to today
    if ($lastDayPrevMonth > new DateTime('now')) {
        $lastDayPrevMonth = new DateTime('now');
    }
    // Set folderDate
    if (!empty($GLOBALS['year'])) {
        $GLOBALS['folderDate'] = $GLOBALS['year'];
    } else {
        $GLOBALS['folderDate'] = $firstDayPrevMonth->format('Ymd') . '-' . $lastDayPrevMonth->format('Ymd');
    }

    $fileDate = $firstDayPrevMonth->format('Y-m');

    // Initial setup with the original branch
    $GLOBALS['reportsDir'] = $GLOBALS['reportRoot'] . "/" . $GLOBALS['project'] . "/" . $GLOBALS['BRANCH'] . "/" . $GLOBALS['folderDate'];
    $workingDir = $GLOBALS['reportsDir'] . "/work";

    // Create directories if they don't exist
    if (!is_dir($GLOBALS['reportsDir'])) {
        mkdir($GLOBALS['reportsDir'], 0777, true);
    }
    if (!is_dir($workingDir)) {
        mkdir($workingDir, 0777, true);
    }

    // Use a temporary output file for GitLogGenerator
    $tempOutputFile = sys_get_temp_dir() . "/git_log_" . uniqid() . ".htm";

    // Run git log (this may change the branch and update $GLOBALS['reportsDir'])
    GitLogGenerator::generate($GLOBALS['targetDir'], $tempOutputFile, $firstDayPrevMonth->format('Y-m-d'), $lastDayPrevMonth->format('Y-m-d'));

    // Now recalculate ALL paths with the potentially updated branch
    $workingDir = $GLOBALS['reportsDir'] . "/work";
    if (!is_dir($GLOBALS['reportsDir'])) {
        mkdir($GLOBALS['reportsDir'], 0777, true);
    }
    if (!is_dir($workingDir)) {
        mkdir($workingDir, 0777, true);
    }


    $outputFile = "$workingDir/monthly_report_{$fileDate}.htm";
    $cliffOutput = "$workingDir/cliff.htm";
    $htmlOutput = $GLOBALS['reportsDir'] . "/" . $GLOBALS['project'] . "_Changelog_" . $fileDate . ".html";

    // Move the temporary file to the correct location
    rename($tempOutputFile, $outputFile);

    GitLogGenerator::postProcessDiffBlocks($outputFile);


    // Scan for first/last commit hashes
    $lines = file($outputFile);
    $firstCommit = '';
    $lastCommit = '';

    // Scan lines in reverse to find last commit
    foreach ($lines as $line) {

        // Find last commit
        if (preg_match('/<h2> +\[ COMMIT ([a-f0-9]+) \]/', $line, $matches)) {

            // If lastCommit is not set, set it
            if ($lastCommit === '') {
                $lastCommit = $matches[1];
            }

            // Always update firstCommit to the latest found (will end up as first commit)
            $firstCommit = $matches[1];
        }
    }
    logger("First commit: $firstCommit\n");
    logger("Last commit: $lastCommit\n");

    // Debug: Check if we have commits
    if (empty($firstCommit) || empty($lastCommit)) {
        logger("Warning: No commits found in the git log output!\n", "WARNING");
        logger("Checking git log directly...\n", "DEBUG");

        // Run a direct git log to see if there are commits in the range
        $gitLogCmd = sprintf(
            'git -C %s log --oneline --since="%s" --until="%s"',
            escapeshellarg($GLOBALS['targetDir']),
            $firstDayPrevMonth->format('Y-m-d'),
            $lastDayPrevMonth->format('Y-m-d')
        );

        logger("Running: $gitLogCmd\n", "DEBUG");
        $gitLogResult = shell_exec($gitLogCmd);
        logger("Git log result:\n$gitLogResult\n", "DEBUG");

        // If still no commits, set firstCommit and lastCommit to empty
        if (empty(trim($gitLogResult))) {
            logger("No commits found in the specified date range. Using all commits instead.\n", "WARNING");
            $firstCommit = '';
            $lastCommit = 'HEAD';
        }
    }


    // Prepare date range text
    $dateRangeText = $firstDayPrevMonth->format('Y-m-d') . " to " . $lastDayPrevMonth->format('Y-m-d');

    // Run cliff report
    CliffReportGenerator::generate($GLOBALS['targetDir'], $GLOBALS['confDir'], $cliffOutput, $firstCommit, $lastCommit);
    CliffReportGenerator::combineReports($cliffOutput, $outputFile, $htmlOutput);

    // Populate title card with project name and date range
    $htmlContent = file_get_contents($htmlOutput);
    logger("Populating title card with project name '" . $GLOBALS['project'] . "' and date range '" . $dateRangeText . "'\n", "DEBUG");

    // Replace placeholders
    $htmlContent = str_replace('PROJECT_NAME_PLACEHOLDER', $GLOBALS['project'], $htmlContent);
    $htmlContent = str_replace('DATE_RANGE_PLACEHOLDER', $dateRangeText, $htmlContent);
    $htmlContent = str_replace('BRANCH_PLACEHOLDER', $GLOBALS['BRANCH'], $htmlContent);

    // Save updated HTML content
    file_put_contents($htmlOutput, $htmlContent);

    // Add anchors/links
    HtmlPostProcessor::addAnchorsAndLinks($htmlOutput);
}
