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
    'store' => [
        'title' => 'Store',
        'kept_for' => 'Up to :days days are kept.',
        'holds' => 'It holds :figure :unit.',
        'projected' => 'At the last week\'s pace it will hold :figure :unit.',
    ],
];
