<?php

namespace Modules\MasterInbox\Screen;

/** The addresses of this module's own style sheet and scripts. */
class Assets
{
    private static $version;

    /** The release this page was made with. An open page sends it with every refresh, so it never takes parts of another release. */
    public static function version()
    {
        if (self::$version === null) {
            $manifest = json_decode((string)file_get_contents(dirname(__DIR__).'/module.json'), true);
            self::$version = $manifest['version'] ?? '';
        }
        return self::$version;
    }

    /** One file's address, with the module's version and the file's date, so a browser never keeps an older release. */
    public static function url($file)
    {
        return asset('modules/masterinbox/'.$file).'?v='.self::version().'-'.@filemtime(dirname(__DIR__).'/Public/'.$file);
    }
}
