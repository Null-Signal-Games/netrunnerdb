<?php

namespace App\DQL;

use Doctrine\ORM\Query\AST\Functions\FunctionNode;
use Doctrine\ORM\Query\AST\Node;
use Doctrine\ORM\Query\Parser;
use Doctrine\ORM\Query\SqlWalker;
use Doctrine\ORM\Query\TokenType;

/**
 * "REPLACE" "(" StringPrimary "," StringSecondary "," StringThird ")"
 *
 *
 * @link    www.prohoney.com
 * @since   2.0
 * @author  Igor Aleksejev
 */
class ReplaceFunction extends FunctionNode
{
    /** @var Node */
    public $stringPrimary;

    /** @var Node */
    public $stringSecondary;

    /** @var Node */
    public $stringThird;

    public function getSql(SqlWalker $sqlWalker): string
    {
        return 'REPLACE(' .
                    $this->stringPrimary->dispatch($sqlWalker) . ', ' .
                    $this->stringSecondary->dispatch($sqlWalker) . ', ' .
                    $this->stringThird->dispatch($sqlWalker) .
                ')';
        /*        return $sqlWalker->getConnection()->getDatabasePlatform()->getReplaceExpression(
                                $this->stringPrimary, $this->stringSecondary, $this->stringThird
                );*/
    }

    public function parse(Parser $parser): void
    {
        $parser->match(TokenType::T_IDENTIFIER);
        $parser->match(TokenType::T_OPEN_PARENTHESIS);
        $this->stringPrimary = $parser->StringPrimary();
        $parser->match(TokenType::T_COMMA);
        $this->stringSecondary = $parser->StringPrimary();
        $parser->match(TokenType::T_COMMA);
        $this->stringThird = $parser->StringPrimary();
        $parser->match(TokenType::T_CLOSE_PARENTHESIS);
    }
}
