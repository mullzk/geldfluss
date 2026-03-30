<?php

namespace Deployer;

require 'recipe/symfony.php';

set('repository', 'git@github.com:mullzk/geldfluss.git');
set('keep_releases', 5);

add('shared_files', ['.env']);
add('shared_dirs', ['var/log', 'var/sessions']);
add('writable_dirs', ['var']);

host('prod')
    ->setHostname('REPLACE_WITH_PROD_HOST')
    ->setRemoteUser('deploy')
    ->setDeployPath('/var/www/geldfluss');

host('staging')
    ->setHostname('REPLACE_WITH_STAGING_HOST')
    ->setRemoteUser('deploy')
    ->setDeployPath('/var/www/geldfluss-staging');
