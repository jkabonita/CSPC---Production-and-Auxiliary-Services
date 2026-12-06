"""Install pinned, self-hosted OCR assets. Run: python scripts/install_local_ocr.py."""
import base64
import gzip
import hashlib
import io
import json
from pathlib import Path
import tarfile
import urllib.request

ROOT = Path(__file__).resolve().parents[1] / 'public/assets/vendor/local-ocr'
PACKAGES = {
    'tesseract.js': ('6.0.1', ['dist/tesseract.min.js', 'dist/worker.min.js',
                             'dist/tesseract.min.js.LICENSE.txt', 'dist/worker.min.js.LICENSE.txt', 'LICENSE.md']),
    'tesseract.js-core': ('6.0.0', [
        'tesseract-core-lstm.wasm.js', 'tesseract-core-lstm.wasm',
        'tesseract-core-simd-lstm.wasm.js', 'tesseract-core-simd-lstm.wasm', 'LICENSE',
    ]),
    'pdfjs-dist': ('5.4.624', ['build/pdf.mjs', 'build/pdf.worker.mjs', 'LICENSE']),
}
PREFIXES = {'pdfjs-dist': ['wasm/', 'standard_fonts/']}

def download(url):
    with urllib.request.urlopen(url, timeout=120) as response:
        return response.read()

def install():
    manifest = {'packages': {}, 'files': {}}
    ROOT.mkdir(parents=True, exist_ok=True)
    for package, (version, files) in PACKAGES.items():
        metadata = json.loads(download(f'https://registry.npmjs.org/{package}/{version}'))
        distribution = metadata['dist']
        archive = download(distribution['tarball'])
        algorithm, checksum = distribution['integrity'].split('-', 1)
        actual = base64.b64encode(hashlib.new(algorithm, archive).digest()).decode()
        if actual != checksum:
            raise RuntimeError(f'Integrity check failed: {package}')
        destination = ROOT / package
        destination.mkdir(exist_ok=True)
        with tarfile.open(fileobj=io.BytesIO(archive), mode='r:gz') as bundle:
            for name in files:
                source = bundle.extractfile('package/' + name)
                if source is None:
                    raise RuntimeError(f'Missing {package}/{name}')
                target = destination / Path(name).name
                target.write_bytes(source.read())
            for name in bundle.getnames():
                relative = name.removeprefix('package/')
                if not any(relative.startswith(prefix) for prefix in PREFIXES.get(package, [])):
                    continue
                source = bundle.extractfile(name) if bundle.getmember(name).isfile() else None
                if source is None:
                    continue
                target = destination / relative
                if not target.resolve().is_relative_to(destination.resolve()):
                    raise RuntimeError('Unsafe asset path')
                target.parent.mkdir(parents=True, exist_ok=True)
                target.write_bytes(source.read())
        manifest['packages'][package] = {'version': version, 'integrity': distribution['integrity']}
        print(f'Installed {package} {version}')

    # Fast English LSTM model, distributed by the Tesseract.js project.
    language_url = 'https://tessdata.projectnaptha.com/4.0.0_fast/eng.traineddata.gz'
    language = download(language_url)
    if len(gzip.decompress(language)) < 1000000:
        raise RuntimeError('Invalid English language model')
    (ROOT / 'eng.traineddata.gz').write_bytes(language)
    manifest['language_source'] = language_url
    for path in sorted(ROOT.rglob('*')):
        if path.is_file() and path.name != 'manifest.json':
            manifest['files'][path.relative_to(ROOT).as_posix()] = hashlib.sha256(path.read_bytes()).hexdigest()
    (ROOT / 'manifest.json').write_text(json.dumps(manifest, indent=2) + '\n', encoding='utf-8')
    print('Local OCR assets installed; scanning needs no API key or external service.')

if __name__ == '__main__':
    install()
