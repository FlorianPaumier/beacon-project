"""Write a reviewable catalogue of runtime types and their declared public methods."""
from pathlib import Path
import argparse
import re

root = Path(__file__).resolve().parents[1]
parser = argparse.ArgumentParser(description=__doc__)
parser.add_argument('--check', action='store_true', help='fail if the published inventory is stale')
args = parser.parse_args()
published = set("""
BeaconAdminBundle Auth/Infrastructure/SqliteAccounts Notification/Infrastructure/Inbox
Panel/UI/Page Panel/UI/Panel Panel/UI/PageLayout Panel/UI/Navigation Panel/UI/Panels Panel/UI/DashboardPage
Resource/UI/ResourceDefinition Resource/UI/Presentation
Table/Domain/Column Table/Domain/TableQuery Table/Domain/SelectFilter Table/Domain/RangeFilter
Table/Domain/TablePage Table/Domain/RangeValue Table/Domain/CustomFilter Table/Domain/RowLayout
Table/Infrastructure/ArrayTableDataSource Table/Infrastructure/DoctrineTableDataSource
Transfer/Infrastructure/Transfers Widget/UI/Widget
""".split())
groups = {'Public': [], 'Internal': []}
for path in sorted((root / 'src').rglob('*.php')):
    if path.name.startswith('.') or path.name.endswith('.tpl.php'):
        continue
    code = path.read_text()
    kind = re.search(r'^(?:(?:abstract|final|readonly) )*(class|enum|interface|trait) (\w+)', code, re.M)
    if not kind or kind[2] != path.stem:
        raise SystemExit(f"Unexpected type declaration in {path}")
    relative = path.relative_to(root / 'src').with_suffix('').as_posix()
    ident = relative.replace('/', '\\')
    methods = re.findall(r'^    (?:(?:abstract|final|static) )*public (?:(?:abstract|final|static) )*function (\w+)\(', code, re.M)
    public = '@api' in code[:kind.start()] or relative in published or '/UI/Builder/' in relative
    if '@internal' in code[:kind.start()]:
        public = False
    groups['Public' if public else 'Internal'].append((ident, path.relative_to(root), kind[1], methods))

lines = ['# Beacon Admin evaluation API', '',
         'Names are relative to Devgeek\\BeaconAdmin. Follow the source links for parameter types, defaults, exceptions, inherited methods and traits. The [compatibility policy](0.50.0.md) defines the scope of support.', '']
for group, entries in groups.items():
    lines += [f'## {group} types ({len(entries)})', '']
    previous = ''
    for ident, path, kind, methods in entries:
        context = ident.split('\\')[0]
        if context != previous:
            lines += [f'### {context}', '']
            previous = context
        suffix = ' · ' + ', '.join(f'\x60{x}\x60' for x in methods) if methods and group == 'Public' else ''
        lines.append(f'- [{ident.replace(chr(92), " › ")}](../../{path}) ({kind}){suffix}')
    lines.append('')
target = root / 'docs/releases/0.50.0-api.md'
inventory = '\n'.join(lines)
if args.check:
    if not target.exists() or target.read_text() != inventory:
        raise SystemExit('API inventory is stale. Run python3 tools/api-inventory.py and review the diff.')
    guide = target.with_name('0.50.0-extensions.md').read_text()
    missing = [ident for ident, path, kind, _ in groups['Public']
               if kind == 'interface' and f'](../../{path})' not in guide]
    if missing:
        raise SystemExit('Document these interfaces in 0.50.0-extensions.md and link their declarations: ' + ', '.join(missing))
else:
    target.write_text(inventory)
