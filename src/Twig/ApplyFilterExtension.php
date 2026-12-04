<?php declare(strict_types=1);

namespace Danilovl\ApplyFilterTwigExtensionBundle\Twig;

use Twig\{
    Environment,
    TwigFunction
};
use Twig\Error\RuntimeError;
use Twig\Extension\AbstractExtension;

class ApplyFilterExtension extends AbstractExtension
{
    public function getFunctions(): array
    {
        return [
            new TwigFunction('apply_filter', $this->applyFilter(...), ['needs_environment' => true, 'is_safe' => ['html']])
        ];
    }

    public function applyFilter(
        Environment $env,
        string $name,
        mixed $value,
        mixed $parameters = null,
        bool $skipChangeParameters = false
    ): string {
        $isValidName = preg_match('~^[a-zA-Z_][a-zA-Z0-9_]*$~', $name) === 1;
        $filter = $env->getFilter($name);
        if (!$isValidName || $filter === null) {
            $message = sprintf('Unknown filter "%s" in apply_filter.', $name);

            throw new RuntimeError($message);
        }

        $context = ['value' => $value];

        $template = sprintf('{{ value | %s }}', $name);

        if ($parameters !== null) {
            $contextArguments = null;

            if (is_array($parameters) && !$skipChangeParameters) {
                $index = 0;
                foreach ($parameters as $parameter) {
                    $key = 'context_' . $index;
                    $context[$key] = $parameter;

                    if ($contextArguments === null) {
                        $contextArguments = 'context_' . $index;
                    } else {
                        $contextArguments .= ', context_' . $index;
                    }

                    $index++;
                }
            } else {
                $contextArguments = 'context';
                $context['context'] = $parameters;
            }

            $template = sprintf('{{ value | %s(%s) }}', $name, $contextArguments);
        }

        return $env->createTemplate($template)->render($context);
    }
}
