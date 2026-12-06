<?php

namespace App\Services;

use Symfony\Component\HttpFoundation\StreamedResponse;
use ZipStream\ZipStream;

class ProgrammeWordDocument
{
    private const NS = 'http://schemas.openxmlformats.org';

    public function download(array $sections, string $filename): StreamedResponse
    {
        return response()->streamDownload(function () use ($sections) {
            $zip = new ZipStream(sendHttpHeaders: false, enableZip64: false);
            $body = '';
            $relationships = '';
            $imageId = 0;

            foreach ($sections as $section) {
                if ($section['page'] ?? false) {
                    $body .= '<w:p><w:r><w:br w:type="page"/></w:r></w:p>';
                }
                $body .= $this->paragraph($section['heading'], bold: true, size: 24, keepNext: true);
                if (filled($section['text'] ?? null)) {
                    $body .= $this->paragraph($section['text']);
                }
                if (isset($section['headings'])) {
                    $body .= $this->table($section['headings'], $section['rows'], $section['empty'] ?? 'Tiada');
                }
                foreach ($section['images'] ?? [] as $image) {
                    $imageId++;
                    $name = 'photo-'.$imageId.'.'.$image['extension'];
                    $zip->addFile('word/media/'.$name, $image['bytes']);
                    $relationships .= '<Relationship Id="photo'.$imageId.'" Type="'.self::NS.'/officeDocument/2006/relationships/image" Target="media/'.$name.'"/>';
                    $body .= $this->picture($imageId, $image['bytes']);
                }
            }

            $zip->addFile('[Content_Types].xml',
                '<Types xmlns="'.self::NS.'/package/2006/content-types">'
                .'<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
                .'<Default Extension="png" ContentType="image/png"/><Default Extension="jpg" ContentType="image/jpeg"/><Default Extension="jpeg" ContentType="image/jpeg"/>'
                .'<Override PartName="/word/document.xml" ContentType="application/vnd.openxmlformats-officedocument.wordprocessingml.document.main+xml"/></Types>'
            );
            $zip->addFile('_rels/.rels', $this->relationships(
                '<Relationship Id="document" Type="'.self::NS.'/officeDocument/2006/relationships/officeDocument" Target="word/document.xml"/>'
            ));
            $zip->addFile('word/_rels/document.xml.rels', $this->relationships($relationships));
            $zip->addFile('word/document.xml',
                '<w:document xmlns:w="'.self::NS.'/wordprocessingml/2006/main" xmlns:r="'.self::NS.'/officeDocument/2006/relationships"'
                .' xmlns:wp="'.self::NS.'/drawingml/2006/wordprocessingDrawing" xmlns:a="'.self::NS.'/drawingml/2006/main" xmlns:pic="'.self::NS.'/drawingml/2006/picture">'
                .'<w:body>'.$body.'<w:sectPr><w:pgSz w:w="11906" w:h="16838"/><w:pgMar w:top="1000" w:right="950" w:bottom="1000" w:left="950" w:header="400" w:footer="400" w:gutter="0"/></w:sectPr></w:body></w:document>'
            );
            $zip->finish();
        }, $filename, ['Content-Type' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document', 'Cache-Control' => 'private, no-store']);
    }

    private function relationships(string $entries): string
    {
        return '<Relationships xmlns="'.self::NS.'/package/2006/relationships">'.$entries.'</Relationships>';
    }

    private function paragraph(?string $value, bool $bold = false, int $size = 20, bool $keepNext = false): string
    {
        $text = htmlspecialchars($value ?? '', ENT_XML1 | ENT_QUOTES | ENT_SUBSTITUTE | ENT_DISALLOWED, 'UTF-8');
        $text = str_replace(["\r\n", "\r"], "\n", $text);
        $text = str_replace("\n", '</w:t><w:br/><w:t xml:space="preserve">', $text);

        return '<w:p><w:pPr>'.($keepNext ? '<w:keepNext/>' : '')
            .'<w:spacing w:after="100"/></w:pPr><w:r><w:rPr>'.($bold ? '<w:b/>' : '')
            .'<w:sz w:val="'.$size.'"/></w:rPr><w:t xml:space="preserve">'.$text.'</w:t></w:r></w:p>';
    }

    private function table(array $headings, array $rows, string $empty): string
    {
        $table = '<w:tbl><w:tblPr><w:tblW w:w="5000" w:type="pct"/><w:tblBorders>';
        foreach (['top', 'left', 'bottom', 'right', 'insideH', 'insideV'] as $border) {
            $table .= '<w:'.$border.' w:val="single" w:sz="4" w:color="647084"/>';
        }
        $table .= '</w:tblBorders></w:tblPr><w:tblGrid>'.str_repeat('<w:gridCol/>', count($headings)).'</w:tblGrid>';

        foreach ([$headings, ...($rows ?: [array_pad([$empty], count($headings), '')])] as $index => $row) {
            $header = $index === 0;
            $table .= '<w:tr><w:trPr><w:cantSplit/>'.($header ? '<w:tblHeader/>' : '').'</w:trPr>';
            foreach ($row as $value) {
                $table .= '<w:tc>'.($header ? '<w:tcPr><w:shd w:fill="E5E9F0"/></w:tcPr>' : '')
                    .$this->paragraph($value, bold: $header).'</w:tc>';
            }
            $table .= '</w:tr>';
        }

        return $table.'</w:tbl>'.$this->paragraph('');
    }

    private function picture(int $id, string $bytes): string
    {
        [$width, $height] = getimagesizefromstring($bytes);
        $fit = min(5100000 / $width, 1750000 / $height);
        $width = (int) ($width * $fit);
        $height = (int) ($height * $fit);
        $extent = 'cx="'.$width.'" cy="'.$height.'"';

        return '<w:p><w:pPr><w:jc w:val="center"/></w:pPr><w:r><w:drawing><wp:inline>'
            .'<wp:extent '.$extent.'/><wp:docPr id="'.$id.'" name="Gambar '.$id.'"/>'
            .'<a:graphic><a:graphicData uri="'.self::NS.'/drawingml/2006/picture"><pic:pic>'
            .'<pic:nvPicPr><pic:cNvPr id="'.$id.'" name="Gambar '.$id.'"/><pic:cNvPicPr/></pic:nvPicPr>'
            .'<pic:blipFill><a:blip r:embed="photo'.$id.'"/><a:stretch><a:fillRect/></a:stretch></pic:blipFill>'
            .'<pic:spPr><a:xfrm><a:off x="0" y="0"/><a:ext '.$extent.'/></a:xfrm>'
            .'<a:prstGeom prst="rect"><a:avLst/></a:prstGeom></pic:spPr></pic:pic>'
            .'</a:graphicData></a:graphic></wp:inline></w:drawing></w:r></w:p>';
    }
}
