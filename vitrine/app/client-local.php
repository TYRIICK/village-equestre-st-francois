<?php
declare(strict_types=1);

function localDirectory(): string
{
    return dirname(__DIR__) . '/.local';
}
