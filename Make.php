<?php

namespace InnStudio\Make;

include __DIR__ . '/vendor/autoload.php';

(new \InnStudio\Prober\Compiler\Compiler(__DIR__))->compile();
