<?php

namespace Autocode;

require_once __DIR__.'./../../../ac-extensions/vendor/autoload.php';
use AcExtensions\AcExtensionMethods;
use Autocode\Models\AcEventExecutionResult;
use Exception;

require_once 'AcEventExecutionResult.php';
require_once 'Autocode.php';

class AcEvents {
    private array $events = [];

    public function execute(string $key, ...$args): AcEventExecutionResult {
        $result = new AcEventExecutionResult();

        try {
            $functionResults = [];

            if (isset($this->events[$key])) {
                $functionsToExecute = $this->events[$key];

                foreach ($functionsToExecute as $functionId => $fun) {
                    $functionResult = null;

                    if (!empty($args)) {
                        $functionResult = call_user_func_array($fun, $args);
                    } else {
                        $functionResult = call_user_func($fun);
                    }

                    if ($functionResult !== null && isset($functionResult->status) && $functionResult->status === "success") {
                        $functionResults[$functionId] = $functionResult;
                    }
                }
            }

            if (!empty($functionResults)) {
                $result->hasResults = true;
                $result->results = $functionResults;
            }

            $result->setSuccess();
        } catch (Exception $ex) {
            $result->setException($ex);
        }

        return $result;
    }

    public function subscribe(string $event, callable $fun): string {
        if (!array_key_exists($event, $this->events)) {
            $this->events[$event] = [];
        }
        $subscriptionId = Autocode::uniqueId();
        $this->events[$event][$subscriptionId] = $fun;
        return $subscriptionId;
    }

    public function unsubscribe(string $subscriptionId): void {
        foreach ($this->events as $event => $eventFunctions) {
            if (array_key_exists($subscriptionId, $eventFunctions)) {
                $this->events[$event] = AcExtensionMethods::arrayRemove($eventFunctions,$eventFunctions[$subscriptionId]);
            }
        }
    }
}
?>