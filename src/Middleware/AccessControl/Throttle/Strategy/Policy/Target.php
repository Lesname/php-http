<?php

declare(strict_types=1);

namespace LesHttp\Middleware\AccessControl\Throttle\Strategy\Policy;

enum Target
{
    case Identity;
    case Ip;
}
