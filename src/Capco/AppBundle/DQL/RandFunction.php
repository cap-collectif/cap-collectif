<?php

namespace Capco\AppBundle\DQL;

use Doctrine\ORM\Query\AST\Functions\FunctionNode;
use Doctrine\ORM\Query\Lexer;
use Doctrine\ORM\Query\Parser;
use Doctrine\ORM\Query\SqlWalker;

class RandFunction extends FunctionNode
{
    public function getSql(SqlWalker $sqlWalker)
    {
        return 'RAND()';
    }

    public function parse(Parser $parser)
    {
        $parser->match(token: Lexer::T_IDENTIFIER);
        $parser->match(token: Lexer::T_OPEN_PARENTHESIS);
        $parser->match(token: Lexer::T_CLOSE_PARENTHESIS);
    }
}
