"""Build the local owner evaluation from the current Git working tree."""
import os
from pathlib import Path
import subprocess
from zipfile import ZIP_DEFLATED, ZipFile, ZipInfo

os.chdir(Path(__file__).resolve().parents[1])
files = subprocess.check_output([
    "git", "ls-files", "-z", "--cached", "--others", "--exclude-standard", "--",
    ".github/workflows", "assets", "config", "docker", "docs", "recipe", "sandbox",
    "src", "templates", "tests", "tools", "translations", ":(exclude)docs/superpowers",
    ":(exclude)docs/dashboard-upgrade-options.md",
    ".gitattributes", ".gitignore", ".php-cs-fixer.dist.php", ".swcrc", "CHANGELOG.md",
    "CONTRIBUTING.md", "LICENSE", "Makefile", "README.md", "RULE.md", "SECURITY.md",
    "bun.lock", "compose.yaml", "composer.json", "deptrac.contexts.yaml",
    "deptrac.layers.yaml", "mago.toml", "package.json", "phpstan.neon.dist",
    "phpunit.xml.dist", "tsconfig.json",
]).decode().split("\0")

output = Path("var/beacon-evaluation.zip")
output.parent.mkdir(exist_ok=True)
temporary = output.with_suffix(".tmp")
with ZipFile(temporary, "w") as archive:
    for name in sorted(set(files) - {""}):
        path = Path(name)
        if path.is_symlink() or path.name.startswith(".env"):
            raise ValueError(f"Review unexpected evaluation input {name}")
        if path.is_file():
            entry = ZipInfo("beacon/" + name)
            entry.external_attr = (0o100755 if name in ("sandbox/bin/start", "sandbox/bin/console") else 0o100644) << 16
            archive.writestr(entry, path.read_bytes(), ZIP_DEFLATED)

required = (
    "composer.json",
    "sandbox/README.md",
    "sandbox/composer.lock",
    "sandbox/package-lock.json",
    "sandbox/bin/console",
    "sandbox/bin/start",
    "sandbox/bin/benchmark.php",
    "sandbox/tests/admin.spec.js",
    "sandbox/tests/owner.spec.js",
    "docs/releases/0.47.0.md",
    "docs/releases/0.48.0.md",
    "docs/releases/0.49.0.md",
    "docs/releases/0.50.0-api.md",
    "docs/releases/0.51.0.md",
    "docs/releases/0.52.0-browser.md",
    "docs/releases/0.52.0-visual.md",
    "docs/releases/0.52.0.md",
    "docs/upgrades/README.md",
)
with ZipFile(temporary) as archive:
    entries = {entry.filename: entry.file_size for entry in archive.infolist()}
    for name in required:
        if not entries.get("beacon/" + name):
            raise ValueError(f"Missing or empty evaluation input {name}")
    damaged = archive.testzip()
    if damaged:
        raise ValueError(f"Corrupt entry {damaged}")
temporary.replace(output)
print(output.resolve())
