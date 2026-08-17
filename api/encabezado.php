<?php
session_start();
header('Access-Control-Allow-Origin: http://localhost:8081');
header("Access-Control-Allow-Headers: Origin, X-Requested-With, Content-Type, Accept");
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE');
header('Access-Control-Allow-Credentials: true');
header('content-type: application/json; charset=utf-8');