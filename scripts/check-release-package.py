#!/usr/bin/env python3
"""Verify the runtime-only distribution directory or final ZIP without extraction."""
import argparse
from hashlib import sha256
from pathlib import Path, PurePosixPath
import stat
import zipfile

SLUG = 'npcink-workflow-toolbox'
ROOT_FILES = {SLUG + '.php', 'readme.txt', 'uninstall.php'}
SUFFIXES = {'assets': {'.js', '.css'}, 'includes': {'.php'},
            'languages': {'.json', '.po', '.mo', '.pot'}, 'modules': {'.php'}}
MARKDOWN_PREFIX = 'assets/smart-ask-markdown/'
MARKDOWN_ENTRY = MARKDOWN_PREFIX + 'markdown-it.min.js'
MARKDOWN_FILES = {
    MARKDOWN_ENTRY: '391f2aa638e75e6c7859d0a5c5650ef0956722a45998f17e05b83bc655778e1e',
    MARKDOWN_PREFIX + 'LICENSE.txt': '792c48c5a849a15fdf9e37e8bcf9e6d1dd13b32b46c642a748a0a46a9919d473',
}
ATTACHMENTS = 'assets/smart-ask-attachments/'
ATTACHMENT_CODE = {'reader.mjs', 'select.mjs', 'extract-worker.mjs'}
ATTACHMENT_FILES = {
    'lib/fflate.mjs', 'lib/fflate-LICENSE.txt',
    'lib/pdf.min.mjs', 'lib/pdf.worker.min.mjs', 'lib/pdfjs-LICENSE.txt',
    'lib/tesseract.mjs', 'lib/tesseract-LICENSE.txt', 'lib/tesseract-NOTICES.txt',
    'lib/ocr/worker.min.js', 'lib/ocr/worker.min.js.LICENSE.txt',
    'lib/ocr/tesseract-core-lstm.wasm.js', 'lib/ocr/CORE-LICENSE.txt',
    'lib/ocr/eng.traineddata.gz', 'lib/ocr/chi_sim.traineddata.gz',
    'lib/cmaps/LICENSE', 'lib/standard_fonts/LICENSE_FOXIT', 'lib/standard_fonts/LICENSE_LIBERATION',
} | ATTACHMENT_CODE
VENDORED_DIGEST = 'da70b37d9badbd2bb1ab7bf09045267290e366df521465bafd2fffcf8f7cab1c'
# SHA-256 of newline-joined, sorted filenames in the pinned PDF.js archive.
PDF_INVENTORY = {
    'lib/cmaps': ({'.bcmap'}, 'bc195b80b0824b6fb56c2986f271dfaa298b56d6e8084de881ff137559756292'),
    'lib/standard_fonts': ({'.pfb', '.ttf'}, '48dd11bf32e2ca37603f5c428a974f1d19f2fe9328783b3218b38883b33b6bbe'),
}


def check_entry(name, is_directory=False, is_symlink=False):
    path = PurePosixPath(name)
    if (not name or path.is_absolute() or '\\' in name
            or any(part in {'', '.', '..'} or part.startswith('.') for part in name.rstrip('/').split('/'))
            or is_symlink):
        raise ValueError('Unsafe package path: ' + name)
    parts = path.parts
    if len(parts) == 1 and name in ROOT_FILES and not is_directory:
        return
    if not is_directory and name.startswith(MARKDOWN_PREFIX):
        if name in MARKDOWN_FILES:
            return
        raise ValueError('Unexpected Smart Ask Markdown runtime file: ' + name)
    if not is_directory and name.startswith(ATTACHMENTS):
        relative = name.removeprefix(ATTACHMENTS)
        parent = PurePosixPath(relative).parent.as_posix()
        if (relative in ATTACHMENT_FILES
                or (parent in PDF_INVENTORY and path.suffix in PDF_INVENTORY[parent][0])):
            return
        raise ValueError('Unexpected Smart Ask attachment runtime file: ' + name)
    allowed = parts[0] in SUFFIXES
    if parts[0] == 'modules':
        allowed = parts == ('modules', 'local-automation-runtime', 'module.php') or parts[:3] == ('modules', 'local-automation-runtime', 'src') or (
            is_directory and parts in [('modules',), ('modules', 'local-automation-runtime')])
    if not allowed or (not is_directory and path.suffix not in SUFFIXES[parts[0]]):
        raise ValueError('Non-runtime package path: ' + name)


def verify(target):
    names = set()
    attachment_digests = {}
    markdown_digests = {}
    admin_source = b''
    if target.is_dir():
        for path in target.rglob('*'):
            name = path.relative_to(target).as_posix()
            check_entry(name, path.is_dir(), path.is_symlink())
            if path.is_file():
                names.add(name)
                if name.startswith(ATTACHMENTS):
                    attachment_digests[name[len(ATTACHMENTS):]] = sha256(path.read_bytes()).hexdigest()
                if name in MARKDOWN_FILES:
                    markdown_digests[name] = sha256(path.read_bytes()).hexdigest()
                elif name == 'includes/Admin_Page.php':
                    admin_source = path.read_bytes()
    else:
        with zipfile.ZipFile(target) as archive:
            seen = set()
            for entry in archive.infolist():
                if entry.filename in seen:
                    raise ValueError('Duplicate ZIP entry: ' + entry.filename)
                seen.add(entry.filename)
                if entry.filename == SLUG + '/' and entry.is_dir():
                    continue
                if not entry.filename.startswith(SLUG + '/'):
                    raise ValueError('Unexpected ZIP root: ' + entry.filename)
                name = entry.filename[len(SLUG) + 1:]
                check_entry(name, entry.is_dir(), stat.S_ISLNK(entry.external_attr >> 16))
                if not entry.is_dir():
                    names.add(name)
                    if name.startswith(ATTACHMENTS):
                        attachment_digests[name[len(ATTACHMENTS):]] = sha256(archive.read(entry)).hexdigest()
                    if name in MARKDOWN_FILES:
                        markdown_digests[name] = sha256(archive.read(entry)).hexdigest()
                    elif name == 'includes/Admin_Page.php':
                        admin_source = archive.read(entry)
            if archive.testzip() is not None:
                raise ValueError('Corrupt ZIP member')
    if not ROOT_FILES.issubset(names):
        raise ValueError('Missing required plugin root files')
    # Historical packages predating the enqueue can still be inspected by this verifier.
    if (markdown_digests or MARKDOWN_ENTRY.encode() in admin_source) and markdown_digests != MARKDOWN_FILES:
        raise ValueError('Missing or modified Smart Ask Markdown runtime files')
    if not all(ATTACHMENTS + path in names for path in ATTACHMENT_FILES):
        raise ValueError('Missing Smart Ask attachment runtime files')
    for directory, (suffixes, expected) in PDF_INVENTORY.items():
        parent = PurePosixPath(ATTACHMENTS + directory)
        filenames = sorted(path.name for name in names if (path := PurePosixPath(name)).parent == parent and path.suffix in suffixes)
        if sha256('\n'.join(filenames).encode()).hexdigest() != expected:
            raise ValueError('Incomplete or unexpected Smart Ask PDF inventory: ' + directory)
    vendor = '\n'.join(f'{name} {digest}' for name, digest in sorted(attachment_digests.items()) if name.startswith('lib/'))
    if sha256(vendor.encode()).hexdigest() != VENDORED_DIGEST:
        raise ValueError('Smart Ask vendor content differs from the pinned inventory')
    source = Path(__file__).resolve().parents[1] / ATTACHMENTS
    for name in ATTACHMENT_CODE:
        if sha256((source / name).read_bytes()).hexdigest() != attachment_digests[name]:
            raise ValueError('Packaged Smart Ask reader differs from source: ' + name)
    return len(names)


if __name__ == '__main__':
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument('target', type=Path)
    args = parser.parse_args()
    try:
        count = verify(args.target)
    except (ValueError, OSError, zipfile.BadZipFile) as error:
        parser.exit(1, 'Release package rejected: ' + str(error) + '\n')
    print(f'Release package runtime-only inventory passed: {count} files.')
