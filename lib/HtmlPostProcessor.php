<?php
// cliff_reporting/lib/HtmlPostProcessor.php

namespace CliffReporting;

/**
 * HTML Post Processor Class
 *
 * This class handles post-processing of HTML output to enhance readability and navigation.
 * It adds anchors and links between changelog items and commit subjects, and properly
 * formats code blocks with syntax highlighting containers.
 *
 * @package CliffReporting
 */
class HtmlPostProcessor
{

    /**
     * Add anchors and cross-references between changelog items and commit subjects
     *
     * This method processes the HTML changelog file to create navigational links between
     * list items in the changelog and their corresponding commit subjects in the git log.
     * It also wraps code diff blocks in proper HTML containers for styling.
     *
     * @param string $changelogFile The path to the HTML changelog file to process
     * @return void
     */
    public static function addAnchorsAndLinks(string $changelogFile): void
    {
        // Exit early if file doesn't exist
        if (!file_exists($changelogFile)) return;
        
        // Initialize processing variables
        $lines = file($changelogFile);
        $newLines = [];
        $commitHash = '';
        $inCode = false;
        $atCount = 0;
        $linkArray = []; // Stores UUID -> normalized text mappings for linking
        
        // Helper function to normalize text for consistent matching between changelog and commits
        $normalize = function($str) {
            $str = html_entity_decode(strip_tags($str));
            $str = strtolower($str);
            $str = preg_replace('/[\p{P}\p{S}]+/u', '', $str); // Remove punctuation and symbols
            $str = preg_replace('/\s+/', ' ', $str); // Collapse whitespace
            return trim($str);
        };
        // Process each line of the HTML file
        foreach ($lines as $line) {
            logger("Processing line: $line", "DEBUG");
            
            // Process changelog list items: create anchors and store for later linking
            if (preg_match('/<li>(.*)<\/li>/', $line, $matches)) {
                // Normalize the list item text and create a unique anchor
                $text = $normalize($matches[1]);
                if ($text !== '') {
                    $uuid = unique_uuid(8);
                    $linkArray[$uuid] = $text;
                    logger("Anchor created: uuid=$uuid, text='$text'", "DEBUG");
                    // Convert list item to a link pointing to the corresponding commit
                    $line = preg_replace('/<li>(.*)<\/li>/', '<li><a href="#' . $uuid . '">$1</a></li>', $line);
                }
            }
            
            // Process commit subject lines: add anchors that match changelog items
            if (preg_match('/<div class="blame-subject"> Subject: (.*) <\/div>/', $line, $matches)) {
                // Try to match this commit subject with a changelog item
                $subject = $normalize($matches[1]);
                $uuid = array_search($subject, $linkArray);
                if ($uuid !== false) {
                    logger("Subject matched: uuid=$uuid, subject='$subject'", "DEBUG");
                    // Add the anchor ID to the subject div for linking from changelog
                    $line = preg_replace('/<div class="blame-subject"> Subject: (.*) <\/div>/', '<div class="blame-subject" id="' . $uuid . '"> Subject: $1 </div>', $line);
                } else {
                    logger("No matching anchor for subject: '$subject'. LinkArray: " . json_encode($linkArray), "WARN");
                }
            }
            
            // Handle code block formatting: close any open code blocks when encountering headers
            if (preg_match('/^<(h2|h3|h4)>/', $line)) {
                // Close any open code block when we hit a header
                if ($inCode) {
                    $newLines[] = "</pre></div>\n";
                    $inCode = false;
                }
                $atCount = 0;
                $newLines[] = $line;
                continue;
            }
            
            // Handle diff chunk headers (@@...@@) - start new code blocks
            if (preg_match('/^@@/', $line)) {
                // Close any previous code block before starting a new one
                if ($inCode) {
                    $newLines[] = "</pre></div>\n";
                    $inCode = false;
                }
                $atCount++;
                // Parse the diff header to separate chunk info from file path
                $parts = explode('@@', $line);
                if (count($parts) >= 3) {
                    $diffLines = $parts[0] . '@@' . $parts[1] . '@@';
                    $rest = substr($line, strlen($diffLines));
                    // Create styled diff header and start code block
                    $newLines[] = "<div class=\"diff-lines\">" . self::htmlEscape($diffLines) . "</div>\n";
                    $newLines[] = "<div class=\"sourceCode\"><pre>\n" . self::htmlEscape($rest) . "\n";
                    $inCode = true;
                } else {
                    $newLines[] = $line;
                }
                continue;
            }
            
            // If we're in a code block, escape HTML entities for proper display
            if ($inCode) {
                $newLines[] = self::htmlEscape($line);
                continue;
            }
            
            // Default: add the line as-is
            $newLines[] = $line;
        }
        
        // Close any remaining open code block
        if ($inCode) {
            $newLines[] = "</pre></div>\n";
        }
        
        // Write the processed content back to the file
        file_put_contents($changelogFile, implode("", $newLines));
    }

    /**
     * Safely escape HTML entities in a string
     *
     * @param string $str The string to escape
     * @return string The escaped string safe for HTML output
     */
    public static function htmlEscape(string $str): string
    {
        return htmlspecialchars($str, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}
