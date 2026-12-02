<?php

declare(strict_types=1);

namespace Pushctl\PushctlLaravel\Enums;

enum AndroidActionStyleHint: string
{
    case Auto = 'auto';
    case TextOnly = 'text_only';
    case IconAndText = 'icon_and_text';
    case IconOnly = 'icon_only';
}
