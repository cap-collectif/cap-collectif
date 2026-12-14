<?php

namespace Capco\AppBundle\Command;

use Box\Spout\Common\Exception\UnsupportedTypeException;
use Box\Spout\Common\Type;
use Box\Spout\Writer\Common\Creator\WriterEntityFactory;
use Box\Spout\Writer\CSV\Writer as CsvWriter;
use Box\Spout\Writer\ODS\Writer as OdsWriter;
use Box\Spout\Writer\WriterInterface;
use Box\Spout\Writer\XLSX\Writer as XLSXWriter;

class WriterFactory
{
    /**
     * @return null|CsvWriter|OdsWriter|XLSXWriter
     *
     * @throws UnsupportedTypeException
     */
    public static function create(string $writerType, string $delimiter = ';'): WriterInterface
    {
        $writer = null;

        $writer = match ($writerType) {
            Type::CSV => WriterEntityFactory::createCSVWriter(),
            Type::XLSX => WriterEntityFactory::createXLSXWriter(),
            Type::ODS => WriterEntityFactory::createODSWriter(),
            default => throw new UnsupportedTypeException(message: 'No writers supporting the given type: ' . $writerType),
        };

        $writer->setFieldDelimiter(fieldDelimiter: $delimiter);

        return $writer;
    }
}
