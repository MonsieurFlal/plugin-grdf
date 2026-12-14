<?php

function grdfhome_install()
{
    grdfhome::cronDaily();
}

function grdfhome_update()
{
    grdfhome::cronDaily();
}

function grdfhome_remove()
{
    $cron = cron::byClassAndFunction('grdfhome', 'pull');
    if (is_object($cron)) {
        $cron->remove();
    }
}
