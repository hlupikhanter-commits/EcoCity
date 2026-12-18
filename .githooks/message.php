<?php

$message = trim(file_get_contents($argv[1]));
$subject = strtok($message, "\n");
if (preg_match('/^(Merge |Revert )/', $subject)) {
    exit;
}
if (mb_strlen($subject) > 72 || ! preg_match('/^(feat|fix|test|refactor|docs|style|perf|chore|build)\((auth|teams|invites|events|registrations|waitlist|notifications|audit|reports|db|site)\)(!)?: (?!fix$|update$|wip$|\d+$|правки$|final\d*$)\S.*(?<!\.)$/iu', $subject, $m)) {
    fwrite(STDERR, "Use type(scope): description, max 72 characters, no final period.\n");
    exit(1);
}
if (($m[1] === 'fix' && ! preg_match('/^Fixes: [a-f0-9]{7,40}/m', $message)) || (! empty($m[3]) && ! str_contains($message, 'BREAKING CHANGE:'))) {
    fwrite(STDERR, "Include Fixes: <hash> for fixes or BREAKING CHANGE: for incompatible changes.\n");
    exit(1);
}
