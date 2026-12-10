<?php
/************************************************************************
 * This file is part of EspoCRM.
 *
 * EspoCRM – Open Source CRM application.
 * Copyright (C) 2014-2026 EspoCRM, Inc.
 * Website: https://www.espocrm.com
 *
 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the GNU Affero General Public License as published by
 * the Free Software Foundation, either version 3 of the License, or
 * (at your option) any later version.
 *
 * This program is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE. See the
 * GNU Affero General Public License for more details.
 *
 * You should have received a copy of the GNU Affero General Public License
 * along with this program. If not, see <https://www.gnu.org/licenses/>.
 *
 * The interactive user interfaces in modified source and object code versions
 * of this program must display Appropriate Legal Notices, as required under
 * Section 5 of the GNU Affero General Public License version 3.
 *
 * In accordance with Section 7(b) of the GNU Affero General Public License version 3,
 * these Appropriate Legal Notices must retain the display of the "EspoCRM" word.
 ************************************************************************/

if (!str_starts_with(php_sapi_name(), 'cli')) {
    die('The file can be run only via CLI.');
}

$options = getopt("a:d:");

if (empty($options['a'])) {
    fwrite(STDOUT, "Error: the option [-a] is required.\n");

    exit;
}

$allPostData = [];

if (!empty($options['d'])) {
    if (!is_string($options['d'])) {
        fwrite(STDOUT, "Error: Incorrect input data.\n");

        exit;
    }

    parse_str($options['d'], $allPostData);

    if (empty($allPostData)) {
        fwrite(STDOUT, "Error: Incorrect input data.\n");

        exit;
    }
}

$action = $options['a'];
$allPostData['action'] = $action;

chdir(dirname(__FILE__));
set_include_path(dirname(__FILE__));

require_once('../bootstrap.php');

require_once 'install/core/EntryRunner.php';
require_once 'install/core/PostData.php';
require_once 'install/core/InstallerConfig.php';

$_SERVER['SERVER_SOFTWARE'] = 'Cli';

$installerConfig = new InstallerConfig();

if ($installerConfig->get('isInstalled')) {
    fwrite(STDOUT, "Error: EspoCRM is already installed.\n");

    exit;
}

if (session_status() != PHP_SESSION_ACTIVE) {
    if (!$installerConfig->get('cliSessionId')) {
        session_start();

        $installerConfig->set('cliSessionId', session_id());
        $installerConfig->save();
    } else {
        session_id($installerConfig->get('cliSessionId'));
    }
}

ob_start();

$postData = new PostData();

foreach ($allPostData as $key => $value) {
    $postData->set((string) $key, $value);
}

try {
    new EntryRunner()->run($postData);
} catch (Throwable $e) {
    fwrite(STDOUT, "Error: ". $e->getMessage() .".\n");

    exit;
}

$result = (string) ob_get_contents();
ob_end_clean();

if (preg_match('/"success":false/i', $result)) {
    $resultData = json_decode($result, true);

    if (empty($resultData)) {
        fwrite(STDOUT, "Error: Unexpected error occurred.\n");

        exit;
    }

    $message =
        "Error: " .
        (!empty($resultData['errors']) ?
            print_r($resultData['errors'], true) :
            $resultData['errorMsg']
        ) . "\n";

    fwrite(STDOUT, $message);

    exit;
}
