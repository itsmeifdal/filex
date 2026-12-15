<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Unduh {{ $fileName }}</title>
    <style>
        body { font-family: system-ui, sans-serif; max-width: 38rem; margin: 4rem auto; padding: 0 1.5rem; color: #172b24; }
        a.download { display: inline-block; padding: .75rem 1rem; border-radius: .5rem; background: #176b4a; color: white; text-decoration: none; }
        [role="status"] { margin-top: 1rem; }
    </style>
</head>
<body>
    <h1>Unduh arsip {{ $workingGroup->code }}</h1>
    <p>Arsip ini berukuran besar. Unduhan akan diproses dalam beberapa bagian dan disimpan sebagai satu file ZIP.</p>
    <a
        class="download"
        href="{{ route('working-groups.archive.download', $workingGroup) }}"
        data-archive-download="{{ $workingGroup->id }}"
        data-archive-name="{{ $fileName }}"
    >Mulai unduh</a>
    <p data-archive-status="{{ $workingGroup->id }}" role="status" aria-live="polite"></p>
    <script src="{{ asset('js/working-group-archive-download.js') }}" defer></script>
</body>
</html>
