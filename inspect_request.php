<?php
require __DIR__.'/vendor/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Http\Kernel::class);
$request = Illuminate\Http\Request::create('/hospital/public/', 'GET');
// Simulate how Apache might look
$_SERVER['REQUEST_URI'] = '/hospital/public/';
$_SERVER['SCRIPT_NAME'] = '/hospital/public/index.php';
$_SERVER['SCRIPT_FILENAME'] = 'D:/wamp64/www/hospital/public/index.php';
$_SERVER['PHP_SELF'] = '/hospital/public/index.php';
$_SERVER['DOCUMENT_ROOT'] = 'D:/wamp64/www';
$request = Illuminate\Http\Request::createFromGlobals();
$request = $request->create('/hospital/public/', 'GET', [], [], [], [
  'REQUEST_URI' => '/hospital/public/',
  'SCRIPT_NAME' => '/hospital/public/index.php',
  'SCRIPT_FILENAME' => 'D:/wamp64/www/hospital/public/index.php',
  'PHP_SELF' => '/hospital/public/index.php',
  'DOCUMENT_ROOT' => 'D:/wamp64/www',
  'HTTP_HOST' => 'localhost',
  'SERVER_NAME' => 'localhost',
  'REQUEST_METHOD' => 'GET',
]);
echo "path=".$request->path().PHP_EOL;
echo "getPathInfo=".$request->getPathInfo().PHP_EOL;
echo "getRequestUri=".$request->getRequestUri().PHP_EOL;
echo "getBaseUrl=".$request->getBaseUrl().PHP_EOL;
echo "getBasePath=".$request->getBasePath().PHP_EOL;
