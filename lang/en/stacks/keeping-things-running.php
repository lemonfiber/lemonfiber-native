<?php

declare(strict_types=1);

return [
    // What stands between one long-running command and the machine, in the
    // operator's words rather than the wire's. Two of the six are the whole
    // reason this group is written out: *installed-unverified* is the answer
    // that reads like running and is not, and *unsupported* is the one that
    // reads like off and cannot be switched on.
    'hosting' => [
        'not-hosted' => 'Runs only while a terminal is open',
        'hosted' => 'Comes back after a restart',
        'installed-unverified' => 'Installed — the machine would not say whether it is running',
        'stopped' => 'Installed, and not running',
        'orphaned' => 'Installed for a program that is no longer there',
        'unsupported' => 'Not available on this machine',
    ],

    // The road in, from the machine's own screen. It names the question
    // rather than the mechanism: an operator knows what a restart is and
    // does not need to know what a launch agent is to want this.
    'what_keeps_running' => 'What survives a restart',

    // How many are installed and are not running. Said before the rows for
    // the stuck screen's reason: somebody who opened this the morning after a
    // reboot should not have to count them.
    'did_not_come_back' => '{1} One thing did not come back|[2,*] :count things did not come back',

    // Only an orphan has one, and it names the program rather than the
    // service — the difference between *this is not running* and *the file it
    // runs is not there any more*.
    'missing_program' => 'The program it runs is gone: :program',

    // A machine that keeps nothing running. Its own sentence rather than a
    // blank list, and distinct from the machine this product cannot configure,
    // which carries an instruction instead.
    'keeps_nothing_running' => 'Nothing here survives a restart',
    'keeps_nothing_running_action' => 'Set one up at the machine, and it will show here.',

    // What the machine uses to keep things running when nobody is signed in.
    // Named rather than described: an operator reading `launchd` can search for
    // it, and a sentence about *the system service manager* leaves them nothing
    // to type.
    'keeps-running' => [
        'launchd' => 'launchd, in your own login session',
        'systemd' => 'systemd, in your own session',
        'task-scheduler' => 'Task Scheduler, in your own account',
        'unsupported' => 'This machine has no service manager lemonfiber sets up',
    ],

    // How a command that wakes on a rhythm has been waking, as the stack tells it.
    'stopped_working' => '{1} One thing has stopped working on time|[2,*] :count things have stopped working on time',
    'wakes' => [
        'late' => 'Has stopped working on time',
        'on-time' => 'Working on time',
        'unknown' => 'Whether it is working on time is not known',
        'last_completed' => 'It last did its work :ago',
        'never' => 'It has not done its work yet',
        'missed' => 'The last try, :ago, came to nothing: :why',
        'guards' => 'Guards: :forms',
        'goes_on_guarding' => 'It goes on guarding: :forms',
        'unguarded' => 'Your data drive is not guarded for that moment.',
    ],

    // Handing one command to this machine to keep running, or taking it back.
    // Each control names its command, so two rows never carry the same words.
    'handing_over' => [
        'install' => 'Keep :name running',
        'start' => 'Start :name',
        'restart' => 'Stop and start :name',
        'remove' => 'Stop keeping :name',
    ],
    'handing_over_asked' => [
        'install' => 'Keep :name running on this machine?',
        'start' => 'Start :name?',
        'restart' => 'Stop and start :name?',
        'remove' => 'Stop keeping :name running?',
    ],
    'handing_over_means' => [
        'install' => 'The machine\'s service manager is asked to run it. The stack then says whether it started and where it writes what it says.',
        'start' => ':name is started on this machine.',
        'restart' => ':name is stopped and started again on this machine.',
        'remove' => 'It will run only while a terminal holds it, and every file the install made is taken back.',
    ],

    // What came of it, as the stack said it. The heading names what was asked
    // for and never says it worked: whether the command runs is the standing.
    'handed_over' => [
        'heading' => [
            'install' => 'Asked to keep :name running',
            'remove' => 'Asked to stop keeping :name running',
            'did_not' => ':name was not handed over',
        ],
        'rehearsed' => 'A rehearsal: nothing on this machine was changed.',
        'stands' => 'Where it stands now: :standing',
        'started' => 'It was started.',
        'not_started' => 'It was not started.',
        'writes_to' => 'What it says is written to :output',
        'writes_unsaid' => 'The stack did not say where what it says is written.',
        'touched' => [
            'install' => 'Written: :file',
            'remove' => 'Taken back: :file',
        ],
        'would_touch' => [
            'install' => 'Would be written: :file',
            'remove' => 'Would be taken back: :file',
        ],
        'touched_nothing' => [
            'install' => 'No file was written.',
            'remove' => 'Nothing was there to take back.',
        ],
    ],

    'pausing' => [
        'heading' => 'Downloads',
        'names_nothing' => 'This names neither pausing nor resuming the downloads',
        'working_it_out' => 'Asking every download client what it is doing',
        'offer_ended' => 'The stack no longer knows what the download clients were doing. Ask again to hear it afresh.',
        'no_clients' => 'This stack runs no download client',
        'not_every_client' => 'Not every download client did this. This is what each one said.',
        'unreached' => 'Could not be reached',
        'unreached_no_reason' => 'It gave no reason',
        'before_and_after' => 'Before: :was. Now: :now.',
        'no_outcome' => 'The stack no longer knows what became of it',
        'no_outcome_action' => 'The download clients may have changed. Ask again to see what each is doing.',
        'a_rehearsal_said' => 'No client was asked anything.',
        'said' => [
            'fetching' => 'Fetching',
            'stopped' => 'Not fetching',
            'unsaid' => 'Did not say',
        ],
        'road' => [
            'pause' => 'Pause downloads',
            'resume' => 'Resume downloads',
        ],
        'what_it_does' => [
            'pause' => 'What pausing does',
            'resume' => 'What resuming does',
        ],
        'explained' => [
            'pause' => 'Every download client stops fetching. Nothing is removed, and resuming lets them fetch again.',
            'resume' => 'Every download client fetches again.',
        ],
        'agree' => [
            'pause' => 'Pause them',
            'resume' => 'Resume them',
        ],
        'working' => [
            'pause' => 'Pausing the downloads',
            'resume' => 'Resuming the downloads',
        ],
        'done' => [
            'pause' => 'The downloads were paused',
            'resume' => 'The downloads were resumed',
        ],
    ],
    'switch' => [
        'title' => 'Choose the forms',
        'what_it_does' => 'Make the forms you choose the active set. What both sets hold keeps running and is not restarted.',
        'none_chosen' => 'Choose at least one form',
        'rehearse' => 'Preview this switch',
        'apply' => 'Make this switch',
        'working' => 'The stack is working on it',
        'no_outcome' => 'The stack no longer has an answer for this.',
        'refused' => 'The stack did not make this switch',
        'unread' => 'The stack could not be asked about this switch.',
        'did' => [
            'rehearsed' => 'A rehearsal: nothing has moved yet. This is what the switch would do.',
            'carried_out' => 'Switched. This is what moved.',
            'failed' => 'The switch failed. This is what it was to move.',
            'unmoved' => 'Nothing moved. Switching installs what is listed here, and nobody has agreed to it.',
        ],
        'stops' => 'Stops',
        'starts' => 'Starts',
        'keeps' => 'Keeps running',
        'not_restarted' => 'Not restarted',
        'nothing_stops' => 'Nothing stops',
        'nothing_starts' => 'Nothing starts',
        'nothing_kept' => 'Nothing is kept running',
        'stopped_with' => 'The command that stops what falls outside',
        'installs_offline' => 'Switching installs each from this build, offline, and then the forms switch. Allowing a service extra access is a separate yes for each, and switching allows none.',
        'installs_beyond_the_shapes' => 'One of these asks an approval beyond the extra access below, which is given at the terminal. Switch there.',
    ],
    'why_it_ended' => [
        'released' => 'Ended: released',
        'let_go' => 'Let go, nobody was asking',
        'quiet' => 'Ended quietly',
    ],
];
