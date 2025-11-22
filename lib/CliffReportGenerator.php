<?php
// cliff_reporting/lib/CliffReportGenerator.php

namespace CliffReporting;
// CliffReportGenerator Class
class CliffReportGenerator
{
    // Generate report using cliff
    public static function generate(
        string $targetDir,
        string $confDir,
        string $cliffOutput,
        string $firstCommit,
        string $lastCommit
    ): void {
        // Generate commit range for cliff
        $commitRange = '';
        // If both firstCommit and lastCommit are provided, create a range
        if (!empty($firstCommit) && !empty($lastCommit)) {
            $commitRange = sprintf('%s..%s', $firstCommit, $lastCommit);
        }
        
        // Build cliff command
        $cmd = sprintf(
            'git -C %s cliff --config %s --output %s %s',
            escapeshellarg($targetDir),
            escapeshellarg($confDir . '/cliff.toml'),
            escapeshellarg($cliffOutput),
            $commitRange
        );
        
        logger("Running cliff command: $cmd\n");

        // Execute cliff command
        $output = shell_exec($cmd . ' 2>&1');
        logger("Cliff command output: $output\n", "DEBUG");
        
        // Check if cliff output file is created and not empty
        if (!file_exists($cliffOutput) || filesize($cliffOutput) == 0) {
            logger("Warning: cliff.htm is empty or doesn't exist!\n", "WARNING");
        }
    }

    // Combine cliff report and git log into final report
    public static function combineReports(
        string $cliffOutput,
        string $gitLogOutput,
        string $finalReport
    ): void {
        // Read cliff and git log contents
        $cliff = file_exists($cliffOutput) ? file_get_contents($cliffOutput) : '';
        // Read git log contents
        $gitlog = file_exists($gitLogOutput) ? file_get_contents($gitLogOutput) : '';
        // Combine into final HTML
        $html = $cliff . "<hr/>" . $gitlog . "</body></html>";
        // Write final report
        file_put_contents($finalReport, $html);
    }
}
