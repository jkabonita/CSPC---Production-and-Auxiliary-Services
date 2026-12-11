"""Run: python tests/regression/transactional_email_mime.py. No messages are sent."""
import email
import os
import struct
import subprocess
import tempfile
from email import policy
from email.headerregistry import HeaderRegistry, MessageIDHeader
from html.parser import HTMLParser
from pathlib import Path
from urllib.parse import unquote

ROOT = Path(__file__).resolve().parents[2]
headers = HeaderRegistry()
headers.map_to_type('content-id', MessageIDHeader)
mime_policy = policy.default.clone(header_factory=headers, raise_on_defect=True)


class InlineImages(HTMLParser):
    def __init__(self):
        super().__init__()
        self.sources = []

    def handle_starttag(self, tag, attrs):
        if tag == 'img':
            self.sources.extend(value for name, value in attrs if name == 'src')


def inspect_message(path, seen_ids):
    message = email.message_from_bytes(path.read_bytes(), policy=mime_policy)
    assert message.get_content_type() == 'multipart/alternative', path
    alternatives = list(message.iter_parts())
    assert alternatives[0].get_content_type() == 'text/plain', path
    related = alternatives[1]
    assert related.get_content_type() == 'multipart/related', path
    assert related.get_param('type') == 'text/html', path
    parts = list(related.iter_parts())
    assert parts[0].get_content_type() == 'text/html', path
    html = parts[0].get_content()
    images = InlineImages()
    images.feed(html)
    inline = {}
    for part in parts[1:]:
        assert part.get_content_type() == 'image/png', path
        assert part.get_content_disposition() == 'inline', path
        content_id = part['Content-ID']
        # Parse Content-ID with the same RFC syntax as Message-ID, including @domain.
        assert content_id is not None and not content_id.defects, (path, content_id)
        cid = str(content_id)[1:-1]
        assert cid not in seen_ids, ('Content-ID reused across messages', cid)
        seen_ids.add(cid)
        payload = part.get_payload(decode=True)
        assert payload[:8] == b'\x89PNG\r\n\x1a\n', (path, cid)
        assert cid not in inline, ('Duplicate inline part', cid)
        inline[cid] = part
        if part.get_filename() in ('cspc.png', 'paxs.png'):
            brand = part.get_filename().split('.')[0]
            assert payload == (ROOT / 'public/images/branding' / f'email-{brand}-96.png').read_bytes(), (path, brand)
            assert struct.unpack('>II', payload[16:24]) == (96, 96), (path, brand)
    assert len(images.sources) == len(inline) >= 2, path
    for source in images.sources:
        assert source.startswith('cid:'), ('Unexpected remote image dependency', source)
        assert unquote(source[4:]) in inline, ('Broken HTML image reference', source)
    assert {part.get_filename() for part in inline.values()} >= {'cspc.png', 'paxs.png'}, path


with tempfile.TemporaryDirectory(prefix='prodaxsys-email-mime-') as output:
    result = subprocess.run(['php', str(ROOT / 'tests/regression/transactional_email.php')], cwd=ROOT,
                            env={**os.environ, 'EMAIL_MIME_DIR': output}, capture_output=True, text=True)
    assert result.returncode == 0, result.stdout + result.stderr
    messages = list(Path(output).glob('*.eml'))
    assert len(messages) >= 40, 'Expected all account, receipt and status email variants'
    seen_ids = set()
    for message in messages:
        inspect_message(message, seen_ids)
    print(f'PASS: {len(messages)} independently parsed MIME messages resolve every logo and QR to a unique, valid inline image; no SMTP messages sent.')
