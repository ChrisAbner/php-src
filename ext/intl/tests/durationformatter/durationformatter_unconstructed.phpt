--TEST--
IntlDurationFormatter::format() rejects an unconstructed object
--EXTENSIONS--
intl
--SKIPIF--
<?php if (version_compare(INTL_ICU_VERSION, '67.0') < 0) die('skip for ICU >= 67.0'); ?>
--FILE--
<?php
$escaped = null;
$arg = new class($escaped) {
    public function __construct(private &$out) {}
    public function __toString(): string {
        $this->out = debug_backtrace(DEBUG_BACKTRACE_PROVIDE_OBJECT)[1]['object'];
        throw new Exception('abort constructor');
    }
};

try {
    new IntlDurationFormatter($arg);
} catch (Exception $e) {
}

try {
    $escaped->format(Time\Duration::fromSeconds(1));
} catch (Error $e) {
    echo $e::class, ': ', $e->getMessage(), "\n";
}
?>
--EXPECT--
Error: Found unconstructed IntlDurationFormatter
