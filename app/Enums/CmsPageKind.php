<?php

namespace App\Enums;

enum CmsPageKind: string
{
    /** Overrides the text of a built-in page (same slug and URL). */
    case Builtin = 'static';

    /** A new page served at /p/{slug}. */
    case Custom = 'custom';
}
