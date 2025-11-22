# Cliff Reporting

A PHP-based tool for generating comprehensive changelog and development reports from Git repositories using [git-cliff](https://git-cliff.org/) and Git log data. This tool creates beautifully formatted HTML reports that combine conventional commit changelogs with detailed Git history.

## Features

- 📋 **Automated Changelog Generation**: Uses git-cliff to create structured changelogs from conventional commits
- 📊 **Detailed Git Log Reports**: Includes full commit history with diffs and author information
- 🔗 **Cross-Referenced Navigation**: Links between changelog items and corresponding commit details
- 📅 **Flexible Date Ranges**: Generate reports for custom date ranges or entire years
- 🌿 **Branch Intelligence**: Automatically falls back to available branches if specified branch has no commits
- 🎨 **Professional HTML Output**: Clean, styled reports ready for sharing or archiving
- 📝 **Comprehensive Logging**: Debug-friendly logging system with multiple verbosity levels

## Dependencies

### Core Requirements

- **PHP 8.1+** - Modern PHP with match expressions and typed properties
- **Git 2.25+** - For repository operations and log generation
- **git-cliff 2.0+** - For changelog generation from conventional commits


## Installation

### Arch Linux / Manjaro

```bash
# Install PHP and Git
sudo pacman -S php git

# Install git-cliff via AUR
yay -S git-cliff
# OR using paru
paru -S git-cliff

# Verify installations
php --version
git --version
git cliff --version
```

### Debian / Ubuntu

```bash
# Update package lists
sudo apt update

# Install PHP and Git
sudo apt install php-cli git

# Install git-cliff (download latest release)
# Check latest version at: https://github.com/orhun/git-cliff/releases
CLIFF_VERSION="2.6.1"  # Update to latest version
wget https://github.com/orhun/git-cliff/releases/download/v${CLIFF_VERSION}/git-cliff-${CLIFF_VERSION}-x86_64-unknown-linux-gnu.tar.gz
tar -xzf git-cliff-${CLIFF_VERSION}-x86_64-unknown-linux-gnu.tar.gz
sudo mv git-cliff-${CLIFF_VERSION}/git-cliff /usr/local/bin/
chmod +x /usr/local/bin/git-cliff

# Alternative: Install via Cargo (if you have Rust installed)
# cargo install git-cliff

# Verify installations
php --version
git --version
git-cliff --version
```

### Fedora / CentOS / RHEL

```bash
# Install PHP and Git
sudo dnf install php-cli git

# Install git-cliff (download latest release)
CLIFF_VERSION="2.6.1"  # Update to latest version
wget https://github.com/orhun/git-cliff/releases/download/v${CLIFF_VERSION}/git-cliff-${CLIFF_VERSION}-x86_64-unknown-linux-gnu.tar.gz
tar -xzf git-cliff-${CLIFF_VERSION}-x86_64-unknown-linux-gnu.tar.gz
sudo mv git-cliff-${CLIFF_VERSION}/git-cliff /usr/local/bin/
chmod +x /usr/local/bin/git-cliff

# Alternative: Install via Cargo (if you have Rust installed)
# dnf install rust cargo
# cargo install git-cliff

# Verify installations
php --version
git --version
git-cliff --version
```

### Windows
<span style="color: red; font-weight: 900; font-size: 0.9rem">*Windows usage has only had minimal testing on a VM*</span>
#### Option 1: Using WSL2 (Recommended)

```bash
# Install WSL2 with Ubuntu
wsl --install -d Ubuntu

# Follow the Debian/Ubuntu instructions above inside WSL
```

#### Option 2: Native Windows Installation

```powershell
# Install Chocolatey (if not already installed)
Set-ExecutionPolicy Bypass -Scope Process -Force; [System.Net.ServicePointManager]::SecurityProtocol = [System.Net.ServicePointManager]::SecurityProtocol -bor 3072; iex ((New-Object System.Net.WebClient).DownloadString('https://community.chocolatey.org/install.ps1'))

# Install PHP
choco install php

# Install Git
choco install git

# Install git-cliff
choco install git-cliff

# Verify installations
php --version
git --version
git-cliff --version
```

#### Option 3: Manual Windows Installation

1. **Install PHP**:
   - Download from [php.net](https://www.php.net/downloads.php)
   - Extract to `C:\php`
   - Add `C:\php` to your PATH environment variable

2. **Install Git**:
   - Download from [git-scm.com](https://git-scm.com/download/win)
   - Run the installer with default settings

3. **Install git-cliff**:
   - Download the latest Windows release from [GitHub releases](https://github.com/orhun/git-cliff/releases)
   - Extract `git-cliff.exe` to a directory in your PATH (e.g., `C:\tools\`)

## Project Setup

1. **Clone or download this repository**:
```bash
git clone <repository-url>
cd cliff_reporting
```

2. **Verify directory structure**:
```
cliff_reporting/
├── main.php              # Entry point script
├── bootstrap.php         # Application bootstrap and configuration
├── README.md             # This file
├── conf/
│   └── cliff.toml        # git-cliff configuration
├── lib/
│   ├── includes.php      # Library loader
│   ├── general_functions.php
│   ├── CliffReportGenerator.php
│   ├── GitLogGenerator.php
│   └── HtmlPostProcessor.php
├── logs/                 # Application logs (auto-created)
└── reports/             # Generated reports (auto-created)
```

3. **Test the installation**:
```bash
php main.php --help
```

## Usage

### Basic Usage

Generate a report for the previous month:
```bash
php main.php -t /path/to/your/git/project
```

### Custom Date Range

Generate a report for a specific date range:
```bash
php main.php -t /path/to/your/project -s 2025-10-01 -e 2025-10-31
```

### Specific Branch

Generate a report for a specific branch:
```bash
php main.php -t /path/to/your/project -b develop
```

### Annual Report

Generate monthly reports for an entire year:
```bash
php main.php -t /path/to/your/project -y 2025
```

### Command Line Options

| Option | Long Form | Description | Required |
|--------|-----------|-------------|----------|
| `-t` | `--target` | Target directory containing the Git project | ✅ Yes |
| `-s` | `--start` | Start date (YYYY-MM-DD format) | ❌ No |
| `-e` | `--end` | End date (YYYY-MM-DD format) | ❌ No |
| `-y` | `--year` | Generate monthly reports for specified year (YYYY) | ❌ No |
| `-b` | `--branch` | Git branch to analyze (default: main) | ❌ No |
| `-h` | `--help` | Show help message | ❌ No |
| `-d` | `--debug` | Enable DEBUG level logging | ❌ No |

### Usage Examples

```bash
# Generate report for the previous month on main branch
php main.php -t /home/user/projects/my-app

# Generate report for October 2025 on develop branch
php main.php -t /home/user/projects/my-app -s 2025-10-01 -e 2025-10-31 -b develop

# Generate all monthly reports for 2025
php main.php -t /home/user/projects/my-app -y 2025

# Generate report from project start to current date
php main.php -t /home/user/projects/my-app -s 2020-01-01
```

## Configuration

### git-cliff Configuration

The tool uses `conf/cliff.toml` to configure changelog generation. Key features:

- **Conventional Commit Parsing**: Automatically categorizes commits by type (feat, fix, docs, etc.)
- **Custom Grouping**: Organizes changes into logical sections with emoji indicators
- **HTML Output**: Generates styled HTML with CSS for professional presentation
- **Flexible Filtering**: Skips certain commit types (like dependency updates)

### Logging Configuration

Adjust logging verbosity by modifying `$GLOBALS['LOG_LEVEL']` in `main.php`:

```php
$GLOBALS['LOG_LEVEL'] = 'DEBUG';  // DEBUG, INFO, WARNING, ERROR
```

Logs are saved in `logs/[project-name]/` with timestamps and caller information.

## Output

The tool generates several files in the `reports/` directory:

```
reports/
└── ProjectName/
    └── BranchName/
        └── DateRange/
            ├── ProjectName_Changelog_2025-10.html  # Final report
            └── work/
                ├── cliff.htm                        # git-cliff output
                └── monthly_report_2025-10.htm       # Git log data
```

### Report Features

- **Title Card**: Project name, date range, and branch information
- **Change Summary**: Categorized changelog from conventional commits
- **Detailed Git Log**: Full commit history with diffs
- **Cross-References**: Clickable links between changelog and commits
- **Professional Styling**: Clean CSS styling for readability

## Troubleshooting

### Common Issues

1. **"No commits found" error**:
   - Verify the target directory contains a Git repository
   - Check if the specified branch exists locally
   - Ensure the date range contains commits

2. **git-cliff not found**:
   - Verify git-cliff is installed and in your PATH
   - Try running `git cliff --version` manually

3. **Permission errors**:
   - Ensure PHP has write permissions to the project directory
   - Check that the logs/ and reports/ directories can be created

4. **Branch fallback warnings**:
   - The tool automatically tries alternative branches if the specified one has no commits
   - Update your local repository: `git fetch --all`

### Debug Mode

Enable detailed logging for troubleshooting:

```bash
# Run with debug the debug flag (-d or --debug)
php main.php -t /path/to/project -d
```

Check logs in `logs/[project-name]/` for detailed execution information.

## Development

### Architecture

- **bootstrap.php**: Application initialization, error handling, logging
- **main.php**: CLI argument parsing and workflow orchestration
- **GitLogGenerator**: Git command execution and HTML formatting
- **CliffReportGenerator**: git-cliff integration and file combination
- **HtmlPostProcessor**: Cross-referencing and code block styling

### Adding Features

1. Create new classes in the `lib/` directory
2. Add includes to `lib/includes.php`
3. Follow the existing namespace structure: `CliffReporting`
4. Use the `logger()` function for consistent logging

### Contributing

1. Follow PSR-12 coding standards
2. Add comprehensive documentation to new functions
3. Include error handling and logging
4. Test on multiple operating systems when possible

## License

This project is developed by Chad Sheridan. Please check with the author for licensing terms.

## Support

For issues, questions, or contributions:

1. Check the troubleshooting section above
2. Review log files for detailed error information
3. Ensure all dependencies are properly installed
4. Verify Git repository structure and permissions
5. Feel free to open an issue in the tracker.

---

**Version**: 1.0.0  
**Author**: Chad Sheridan  
**Dependencies**: PHP 8.1+, Git 2.25+, git-cliff 2.0+
