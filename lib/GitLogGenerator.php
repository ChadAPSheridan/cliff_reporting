<?php
// cliff_reporting/lib/GitLogGenerator.php

namespace CliffReporting;

/**
 * Git Log Generator Class
 *
 * This class handles the generation of git log output in HTML format for specified date ranges.
 * It can automatically fallback to different branches if the specified branch has no commits
 * in the given date range.
 *
 * @package CliffReporting
 */
class GitLogGenerator
{
    /**
     * Generate git log output in HTML format for a specified date range
     *
     * This method attempts to generate a git log for the specified branch and date range.
     * If no commits are found on the specified branch, it will try alternative branches
     * (main, master, portaldev, develop, dev, development) and switch to the first one
     * that contains commits in the specified date range.
     *
     * @param string $targetDir The directory containing the git repository
     * @param string $outputFile The file path where the HTML output will be written
     * @param string $startDate The start date for the log range (YYYY-MM-DD format)
     * @param string $endDate The end date for the log range (YYYY-MM-DD format)
     * @return void
     */
    public static function generate(
        string $targetDir,
        string $outputFile,
        string $startDate,
        string $endDate
    ): void {
        // Get the user-specified branch and define fallback branches
        $suppliedBranch = $GLOBALS['BRANCH'];
        $branches = [$suppliedBranch, 'main', 'master', 'portaldev', 'develop', 'dev', 'development'];
        $output = null;

        // Try each branch until we find one with commits in the date range
        foreach ($branches as $branch) {
            $cmd = sprintf(
                'cd %s && git log %s --since="%s 00:00:00" --until="%s 23:59:59" --no-merges -p --date=format:"%%Y-%%m-%%d %%H:%%M:%%S" --pretty=format:"%%n%%n<h2> [ COMMIT %%h ] </h2>%%n<div class=\"blame\"> Author : %%an </div>%%n<div class=\"blame\"> Date   : %%ad </div>%%n<div class=\"blame-subject\"> Subject: %%s </div>%%n<hr/>%%n" 2>/dev/null',
                escapeshellarg($targetDir),
                escapeshellarg($branch),
                $startDate,
                $endDate
            );
            logger("Running git log command: $cmd\n", "DEBUG");
            $output = shell_exec($cmd);

            // Check if we got output from this branch
            if ($output !== null && $output !== '') {
                logger("Git log succeeded on branch: $branch\n", "DEBUG");
                // If we switched branches, update globals and warn user
                if ($branch !== $suppliedBranch) {
                    logger("Note: switched to branch '$branch' as '$suppliedBranch' had no commits in the specified date range ($startDate to $endDate).\n", "WARNING");
                    echo "Warning: switched to branch '$branch' as '$suppliedBranch' had no commits in the specified date range ($startDate to $endDate).\nIs the " . $suppliedBranch . " branch on the local repository?\nYou may want to fetch or check out the branch if needed.\n";
                    // Update global variables to reflect the branch we actually used
                    $GLOBALS['BRANCH'] = $branch;
                    $GLOBALS['reportsDir'] = $GLOBALS['reportRoot'] . "/" . $GLOBALS['project'] . "/" . $GLOBALS['BRANCH'] . "/" . $GLOBALS['folderDate'];
                }
                break;
            }
        }

        // Handle case where no branch had commits in the date range
        if ($output === null || $output === '') {
            logger("git log command failed for both main, master, portaldev, develop, dev, development, and " . $GLOBALS['BRANCH'] . " branches.", "ERROR");
            echo "Error: git log command failed for all checked branches.\nIs the repository empty or is the " . $GLOBALS['BRANCH'] . " branch not on the local repository?\nYou may want to fetch or check out the branch if needed.\n";
        }
        // Write the git log output to file
        file_put_contents($outputFile, $output);
    }

    /**
     * Post-process git log output to wrap diff blocks in HTML headers
     *
     * This method reads the git log output file and wraps lines starting with 'diff'
     * in HTML h4 tags for better formatting in the final report.
     *
     * @param string $outputFile The path to the git log output file to process
     * @return void
     */
    public static function postProcessDiffBlocks(string $outputFile): void
    {
        // Read all lines from the output file
        $lines = file($outputFile);
        $newLines = [];
        // Process each line, wrapping diff headers in HTML tags
        foreach ($lines as $line) {
            if (preg_match('/^diff/', $line)) {
                // Wrap diff lines in h4 tags for better visual separation
                $newLines[] = "<h4>";
                $newLines[] = $line;
                $newLines[] = "</h4>";
            } else {
                $newLines[] = $line;
            }
        }
        // Write the processed content back to the file
        file_put_contents($outputFile, implode("", $newLines));
    }
}
