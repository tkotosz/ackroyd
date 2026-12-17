<?php

declare(strict_types=1);

namespace Ackroyd\Core\Error;

/**
 * Why `magento-cloud` failed, when it is one of the reasons it gives often enough to answer in
 * Ackroyd's own words (its own advice suits its own commands, not Ackroyd's): not logged in, no
 * project or environment named (and the folder names none), or one that doesn't exist.
 */
enum CloudProblem
{
    case NotLoggedIn;
    case NoProject;
    case ProjectNotFound;
    case NoEnvironment;
    case EnvironmentNotFound;
    case Other;
}
