<?php

declare(strict_types=1);

namespace Gletscherphoenix\StateMachine\Exceptions;

use Gletscherphoenix\StateMachine\Contracts\HasTransitions;
use Illuminate\Container\Container;
use Illuminate\Contracts\Debug\ExceptionHandler;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use RuntimeException;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

/**
 * The state in the database changed since the model was loaded, so a transition checked against the
 * loaded state was not saved. Thrown only with
 * {@see \Gletscherphoenix\StateMachine\StateMachine::preventStaleTransitions()}.
 */
final class StaleStateTransition extends RuntimeException
{
    public function __construct(
        public readonly Model $model,
        public readonly string $attribute,
        public readonly ?HasTransitions $from,
        public readonly ?HasTransitions $to,
    ) {
        $fromValue = $from->value ?? 'null';
        $toValue = $to->value ?? 'null';

        parent::__construct('Transition of ['.$model::class."::{$attribute}] from [{$fromValue}] to [{$toValue}] was not saved: the stored state is no longer [{$fromValue}].");
    }

    /**
     * Render as 409 Conflict (JSON when the request expects it) instead of a server error: the state
     * the request was based on is outdated, e.g. a stale form or a double submit. Map the exception
     * in bootstrap/app.php ($exceptions->map(...)) to render it differently.
     */
    public function render(Request $request): Response
    {
        return Container::getInstance()->make(ExceptionHandler::class)
            ->render($request, new ConflictHttpException('The state changed in the meantime. Reload and try again.', $this));
    }
}
