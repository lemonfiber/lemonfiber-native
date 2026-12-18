<?php

declare(strict_types=1);

return [
    'title' => 'Metrics',
    'hosted' => 'This machine runs the scraper',
    'not_hosted' => 'This machine does not run the scraper yet, so nothing new is gathered',
    'state' => [
        'unconfigured' => 'Not set up: no service in this stack offers metrics',
        'healthy' => 'Healthy: every service answered with every series it offers',
        'partial' => 'Partly working: a service is down or is missing a series',
        'stale' => 'Stale: nothing has been gathered for over two rounds',
        'unconfigured-store' => 'Not kept: the store cannot be written, so nothing gathered is kept',
    ],
    'remedy' => [
        'unconfigured' => 'A service is watched once its definition says where it offers metrics.',
        'healthy' => 'Nothing needs doing.',
        'partial' => 'The services below say which one is down or what it is missing.',
        'stale' => 'Check that the machine running the scraper is on and that the scraper runs there.',
        'unconfigured-store' => 'Free space where the stack keeps its data, or let it write there, so what is gathered is kept.',
    ],
    'target' => [
        'up' => 'Answering',
        'down' => 'Down',
        'unmonitored' => 'Not watched: it offers no metrics',
    ],
    'targets' => [
        'title' => 'Services',
        'none' => 'This stack runs no service yet',
        'last_scrape' => 'Last gathered :ago',
        'never' => 'Never gathered',
        'down_remedy' => 'Check that :service is running and answers where its definition says it offers metrics.',
        'why' => 'It said: :why',
        'missing' => 'Missing: :series',
        'dropped' => '{1} One series over the most kept was dropped today|[2,*] :count series over the most kept were dropped today',
    ],
    'dashboards' => [
        'title' => 'Dashboards',
        'none' => 'No dashboard is generated from this stack yet',
        'empty' => 'Drawing nothing: :panels',
        'changed_by_hand' => 'Changed by hand or gone since it was written, and kept as it is. Writing them again puts it back.',
        'drawn_on_the_web' => 'The dashboards are drawn on the web console, not in this app. Open one there to see its panels.',
        'open' => 'Open on the web console',
        'open_named' => 'Open :title on the web console',
        'would_not_open' => 'This phone would not open the address. Type it into a browser instead, or scan the code with another device.',
        'no_code' => 'This address could not be drawn as a code. Type it into a browser on the other device instead.',
        'scan' => 'Scan the code with another device to open it there.',
        'no_address' => 'There is no address to open this one at.',
    ],
    'renderer' => [
        'none' => 'Nothing draws the dashboards: install a plugin that renders metrics.',
        'draws' => ':plugin draws the dashboards',
        'not_as_generated' => 'It holds these not as generated: :dashboards. Writing them again hands them to it again.',
    ],
    'now' => [
        'running' => 'Asking the stack',
        'no_outcome' => 'It ended with nothing to show',
        'refused' => 'The stack refused it',
        'regenerate' => 'Write them again',
        'regenerating_puts_back' => 'Writing them again writes the services gathered and the dashboards from the stack\'s definition, puts back what was changed by hand, and hands the dashboards to what draws them.',
        'prove' => 'Run the proof',
        'the_proof_checks' => 'The proof checks that each service answers with each series it offers, that each panel draws something, and that what draws the dashboards holds them as generated. It changes nothing in the services.',
    ],
    'store' => [
        'title' => 'Store',
        'kept_for' => 'Up to :days days are kept.',
        'holds' => 'It holds :figure :unit.',
        'projected' => 'At the last week\'s pace it will hold :figure :unit.',
    ],
];
