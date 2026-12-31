{{-- One sentence about a title's files, with their size where it was read. --}}
<x-design::body>{{ trans_choice($files->said, $files->count, ['size' => $files->size === null ? __('stacks.run_back.files.size_unread') : __($files->size->said, $files->size->filling), 'why' => $files->why]) }}</x-design::body>
