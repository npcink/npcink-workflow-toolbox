"""Exercise the actual distribution copy and final ZIP guard with dirty inputs."""
import importlib.util
from pathlib import Path
import subprocess
import tempfile
import zipfile

ROOT = Path(__file__).resolve().parents[1]
spec = importlib.util.spec_from_file_location('release_package', ROOT / 'scripts/check-release-package.py')
package = importlib.util.module_from_spec(spec)
spec.loader.exec_module(package)

with tempfile.TemporaryDirectory(prefix='toolbox-release-test-') as temp:
    source = Path(temp) / 'source'
    target = Path(temp) / package.SLUG
    source.mkdir()
    for name in package.ROOT_FILES:
        (source / name).write_text('fixture')
    (source / 'includes').mkdir()
    (source / 'includes/Admin_Page.php').write_text(package.MARKDOWN_ENTRY)
    (source / 'assets').mkdir()
    (source / 'assets/editor.js').write_text('/* runtime */')
    for name in {*package.MARKDOWN_FILES, *package.CODE_FORMAT_VENDOR, package.CODE_FORMAT_ENTRY}:
        path = source / name
        path.parent.mkdir(parents=True, exist_ok=True)
        path.write_bytes((ROOT / name).read_bytes())
    pdf_files = {
        str(path.relative_to(ROOT / package.ATTACHMENTS))
        for directory, (suffixes, _) in package.PDF_INVENTORY.items()
        for path in (ROOT / package.ATTACHMENTS / directory).iterdir() if path.suffix in suffixes
    }
    for name in package.ATTACHMENT_FILES | pdf_files:
        path = source / package.ATTACHMENTS / name
        path.parent.mkdir(parents=True, exist_ok=True)
        path.write_bytes((ROOT / package.ATTACHMENTS / name).read_bytes())
    for name in ['output/playwright/article.txt', 'artifacts/trace.json', '.local-evidence/receipt.json',
                 'includes/debug.log', '.env', '.env.production', 'assets/browser.zip']:
        path = source / name
        path.parent.mkdir(parents=True, exist_ok=True)
        path.write_text('development fixture must not ship')
    subprocess.run(['rsync', '-a', '--exclude-from=' + str(ROOT / '.distignore'),
                    str(source) + '/', str(target) + '/'], check=True)
    expected_count = 5 + len(package.MARKDOWN_FILES) + len(package.ATTACHMENT_FILES) + len(pdf_files) + len(package.CODE_FORMAT_VENDOR) + 1
    assert package.verify(target) == expected_count
    archive = Path(temp) / 'plugin.zip'
    with zipfile.ZipFile(archive, 'w') as output:
        for path in target.rglob('*'):
            if path.is_file():
                output.write(path, package.SLUG + '/' + path.relative_to(target).as_posix())
    assert package.verify(archive) == expected_count
    markdown_asset = target / next(iter(package.MARKDOWN_FILES))
    markdown_bytes = markdown_asset.read_bytes()
    markdown_asset.write_text('changed Markdown runtime')
    try:
        package.verify(target)
    except ValueError as error:
        assert 'Missing or modified Smart Ask Markdown runtime files' in str(error)
    else:
        raise AssertionError('Accepted modified Markdown runtime')
    markdown_asset.write_bytes(markdown_bytes)
    for name in package.MARKDOWN_FILES:
        (target / name).unlink()
    try:
        package.verify(target)
    except ValueError as error:
        assert 'Missing or modified Smart Ask Markdown runtime files' in str(error)
    else:
        raise AssertionError('Accepted WordPress enqueue that points to a missing Markdown runtime')
    for name in package.MARKDOWN_FILES:
        (target / name).write_bytes((source / name).read_bytes())
    for name in (package.CODE_FORMAT_ENTRY, next(iter(package.CODE_FORMAT_VENDOR))):
        code_file = target / name
        for tamper in (code_file.unlink, lambda: code_file.write_text('changed code formatter')):
            tamper()
            try:
                package.verify(target)
            except ValueError as error:
                assert 'Missing or modified code formatter runtime files' in str(error)
            else:
                raise AssertionError('Accepted missing or modified code formatter: ' + name)
            code_file.write_bytes((source / name).read_bytes())
    model = target / package.ATTACHMENTS / 'lib/ocr/eng.traineddata.gz'
    model.unlink()
    try:
        package.verify(target)
    except ValueError as error:
        assert 'Missing Smart Ask attachment runtime files' in str(error)
    else:
        raise AssertionError('Accepted incomplete attachment runtime')
    model.write_bytes((ROOT / package.ATTACHMENTS / 'lib/ocr/eng.traineddata.gz').read_bytes())
    pdf_asset = target / package.ATTACHMENTS / min(pdf_files)
    pdf_asset.unlink()
    try:
        package.verify(target)
    except ValueError as error:
        assert 'Smart Ask PDF inventory' in str(error)
    else:
        raise AssertionError('Accepted incomplete PDF runtime')
    pdf_asset.write_text('changed asset with the correct filename')
    try:
        package.verify(target)
    except ValueError as error:
        assert 'vendor content differs' in str(error)
    else:
        raise AssertionError('Accepted modified PDF runtime')
    pdf_asset.write_bytes((ROOT / package.ATTACHMENTS / min(pdf_files)).read_bytes())
    for name in ['output/article.png', 'assets/debug.log', 'includes/secret.json',
                 'assets/unrelated.mjs', package.CODE_FORMAT + 'extra.js', package.ATTACHMENTS + 'lib/unknown.gz',
                 'modules/local-automation-runtime/tests/fixture.php', 'unexpected.php']:
        path = target / name
        path.parent.mkdir(parents=True, exist_ok=True)
        path.write_text('must reject')
        try:
            package.verify(target)
        except ValueError:
            pass
        else:
            raise AssertionError('Accepted non-runtime file: ' + name)
        path.unlink()
        # Remove empty development directories too; they are not distribution roots.
        while path.parent != target and not any(path.parent.iterdir()):
            path.parent.rmdir()
            path = path.parent
    (target / 'includes').mkdir(exist_ok=True)
    (target / 'includes/linked.php').symlink_to(source / next(iter(package.ROOT_FILES)))
    try:
        package.verify(target)
    except ValueError:
        pass
    else:
        raise AssertionError('Accepted symlink')
    for member in ['../escape.php', package.SLUG + '/includes/../secret.php',
                   package.SLUG + '/output/trace.json', package.SLUG + '/.env']:
        with zipfile.ZipFile(archive, 'w') as output:
            for name in package.ROOT_FILES:
                output.writestr(package.SLUG + '/' + name, 'required runtime file')
            output.writestr(member, 'must reject')
        try:
            package.verify(archive)
        except ValueError:
            pass
        else:
            raise AssertionError('Accepted unsafe ZIP member: ' + member)
print('Release packaging: dirty-tree exclusions, runtime files, symlinks and final ZIP rejection passed.')
