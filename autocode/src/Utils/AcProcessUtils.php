<?php

namespace Autocode\Utils;

class AcProcessUtils {
    /**
     * Executes a command and returns the output.
     * Simple implementation mirroring the intent of ac_process_utils.dart.
     */
    public static function execute(string $command): string {
        return shell_exec($command) ?? '';
    }

    public static function runAsync(string $command): void {
        if (stristr(PHP_OS, 'WIN')) {
            pclose(popen("start /B " . $command, "r"));
        } else {
            exec($command . " > /dev/null &");
        }
    }
}
