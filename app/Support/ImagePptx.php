<?php

namespace App\Support;

use RuntimeException;
use ZipArchive;

/**
 * Minimal PowerPoint (.pptx) writer: slides of a given size holding pictures and one-line text
 * boxes, positioned in mm. Enough for editable cards, with no dependency (like ImagePdf). An
 * image used on several slides (the card front, the blank back art) is stored once.
 *
 * Shapes:
 *   ['type' => 'picture', 'name', 'image' => key, 'x', 'y', 'w', 'h']
 *   ['type' => 'text', 'name', 'text', 'x', 'y', 'w', 'h', 'font', 'bold', 'pt', 'color' => 'RRGGBB', 'align' => 'l'|'ctr']
 */
final class ImagePptx
{
    private const NS = 'xmlns:a="http://schemas.openxmlformats.org/drawingml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships" xmlns:p="http://schemas.openxmlformats.org/presentationml/2006/main"';

    private const REL = 'http://schemas.openxmlformats.org/officeDocument/2006/relationships/';

    /** @var array<string, array{file: string, bytes: string}> */
    private array $images = [];

    /** @var list<array{name: string, shapes: list<array<string, mixed>>}> */
    private array $slides = [];

    public function __construct(private readonly float $widthMm, private readonly float $heightMm) {}

    /** @param  'jpeg'|'png'  $type */
    public function addImage(string $key, string $bytes, string $type): void
    {
        $this->images[$key] = ['file' => 'image'.(count($this->images) + 1).'.'.$type, 'bytes' => $bytes];
    }

    /** @param  list<array<string, mixed>>  $shapes  drawn in order (the first is at the back) */
    public function addSlide(string $name, array $shapes): void
    {
        $this->slides[] = ['name' => $name, 'shapes' => $shapes];
    }

    public function output(): string
    {
        $tmp = tempnam(sys_get_temp_dir(), 'pptx');
        $zip = new ZipArchive;
        if ($zip->open($tmp, ZipArchive::OVERWRITE) !== true) {
            throw new RuntimeException('No se pudo crear el archivo PowerPoint.');
        }

        foreach ($this->parts() as $path => $body) {
            $zip->addFromString($path, $body);
        }
        $zip->close();

        $bytes = (string) file_get_contents($tmp);
        unlink($tmp);

        return $bytes;
    }

    /** @return array<string, string> path in the zip => contents ([Content_Types].xml first) */
    private function parts(): array
    {
        $n = count($this->slides);
        $parts = ['[Content_Types].xml' => $this->contentTypes()];

        $parts['_rels/.rels'] = $this->rels([
            ['officeDocument', 'ppt/presentation.xml'],
            ['http://schemas.openxmlformats.org/package/2006/relationships/metadata/core-properties', 'docProps/core.xml'],
            ['extended-properties', 'docProps/app.xml'],
        ]);
        $parts['docProps/core.xml'] = $this->xml('<cp:coreProperties xmlns:cp="http://schemas.openxmlformats.org/package/2006/metadata/core-properties" xmlns:dc="http://purl.org/dc/elements/1.1/" xmlns:dcterms="http://purl.org/dc/terms/" xmlns:xsi="http://www.w3.org/2001/XMLSchema-instance">'
            .'<dc:title>Tarjetas</dc:title><dc:creator>TapFlower</dc:creator>'
            .'<dcterms:created xsi:type="dcterms:W3CDTF">'.gmdate('Y-m-d\TH:i:s\Z').'</dcterms:created></cp:coreProperties>');
        $parts['docProps/app.xml'] = $this->xml('<Properties xmlns="http://schemas.openxmlformats.org/officeDocument/2006/extended-properties">'
            ."<Application>TapFlower</Application><Slides>{$n}</Slides></Properties>");

        $slideIds = '';
        $presRels = [['slideMaster', 'slideMasters/slideMaster1.xml']];
        for ($i = 1; $i <= $n; $i++) {
            $slideIds .= '<p:sldId id="'.(255 + $i).'" r:id="rId'.($i + 1).'"/>';
            $presRels[] = ['slide', "slides/slide{$i}.xml"];
        }
        $presRels[] = ['theme', 'theme/theme1.xml'];
        $presRels[] = ['presProps', 'presProps.xml'];
        $presRels[] = ['viewProps', 'viewProps.xml'];
        $presRels[] = ['tableStyles', 'tableStyles.xml'];

        $parts['ppt/presentation.xml'] = $this->xml('<p:presentation '.self::NS.' saveSubsetFonts="1">'
            .'<p:sldMasterIdLst><p:sldMasterId id="2147483648" r:id="rId1"/></p:sldMasterIdLst>'
            ."<p:sldIdLst>{$slideIds}</p:sldIdLst>"
            .'<p:sldSz cx="'.$this->emu($this->widthMm).'" cy="'.$this->emu($this->heightMm).'"/>'
            .'<p:notesSz cx="6858000" cy="9144000"/></p:presentation>');
        $parts['ppt/_rels/presentation.xml.rels'] = $this->rels($presRels);
        $parts['ppt/presProps.xml'] = $this->xml('<p:presentationPr '.self::NS.'/>');
        $parts['ppt/viewProps.xml'] = $this->xml('<p:viewPr '.self::NS.'/>');
        $parts['ppt/tableStyles.xml'] = $this->xml('<a:tblStyleLst xmlns:a="http://schemas.openxmlformats.org/drawingml/2006/main" def="{5C22544A-7EE6-4342-B048-85BDC9FD1C3A}"/>');
        $parts['ppt/theme/theme1.xml'] = $this->theme();

        $emptyTree = '<p:spTree><p:nvGrpSpPr><p:cNvPr id="1" name=""/><p:cNvGrpSpPr/><p:nvPr/></p:nvGrpSpPr>'
            .'<p:grpSpPr><a:xfrm><a:off x="0" y="0"/><a:ext cx="0" cy="0"/><a:chOff x="0" y="0"/><a:chExt cx="0" cy="0"/></a:xfrm></p:grpSpPr>';
        $level = '<a:lvl1pPr><a:defRPr lang="es-MX"/></a:lvl1pPr>';
        $parts['ppt/slideMasters/slideMaster1.xml'] = $this->xml('<p:sldMaster '.self::NS.'>'
            .'<p:cSld><p:bg><p:bgRef idx="1001"><a:schemeClr val="bg1"/></p:bgRef></p:bg>'.$emptyTree.'</p:spTree></p:cSld>'
            .'<p:clrMap bg1="lt1" tx1="dk1" bg2="lt2" tx2="dk2" accent1="accent1" accent2="accent2" accent3="accent3" accent4="accent4" accent5="accent5" accent6="accent6" hlink="hlink" folHlink="folHlink"/>'
            .'<p:sldLayoutIdLst><p:sldLayoutId id="2147483649" r:id="rId1"/></p:sldLayoutIdLst>'
            ."<p:txStyles><p:titleStyle>{$level}</p:titleStyle><p:bodyStyle>{$level}</p:bodyStyle><p:otherStyle>{$level}</p:otherStyle></p:txStyles>"
            .'</p:sldMaster>');
        $parts['ppt/slideMasters/_rels/slideMaster1.xml.rels'] = $this->rels([['slideLayout', '../slideLayouts/slideLayout1.xml'], ['theme', '../theme/theme1.xml']]);
        $parts['ppt/slideLayouts/slideLayout1.xml'] = $this->xml('<p:sldLayout '.self::NS.' type="blank" preserve="1">'
            .'<p:cSld name="Tarjeta">'.$emptyTree.'</p:spTree></p:cSld><p:clrMapOvr><a:masterClrMapping/></p:clrMapOvr></p:sldLayout>');
        $parts['ppt/slideLayouts/_rels/slideLayout1.xml.rels'] = $this->rels([['slideMaster', '../slideMasters/slideMaster1.xml']]);

        foreach ($this->slides as $i => $slide) {
            $rels = [['slideLayout', '../slideLayouts/slideLayout1.xml']];
            $shapes = '';
            foreach ($slide['shapes'] as $j => $shape) {
                $id = $j + 2;
                if ($shape['type'] === 'picture') {
                    $rels[] = ['image', '../media/'.$this->images[$shape['image']]['file']];
                    $shapes .= $this->picture($id, $shape, 'rId'.count($rels));
                } else {
                    $shapes .= $this->text($id, $shape);
                }
            }
            $k = $i + 1;
            $parts["ppt/slides/slide{$k}.xml"] = $this->xml('<p:sld '.self::NS.'>'
                .'<p:cSld name="'.$this->esc($slide['name']).'">'.$emptyTree.$shapes.'</p:spTree></p:cSld>'
                .'<p:clrMapOvr><a:masterClrMapping/></p:clrMapOvr></p:sld>');
            $parts["ppt/slides/_rels/slide{$k}.xml.rels"] = $this->rels($rels);
        }

        foreach ($this->images as $img) {
            $parts['ppt/media/'.$img['file']] = $img['bytes'];
        }

        return $parts;
    }

    private function picture(int $id, array $s, string $rel): string
    {
        return '<p:pic><p:nvPicPr><p:cNvPr id="'.$id.'" name="'.$this->esc($s['name']).'"/>'
            .'<p:cNvPicPr><a:picLocks noChangeAspect="1"/></p:cNvPicPr><p:nvPr/></p:nvPicPr>'
            .'<p:blipFill><a:blip r:embed="'.$rel.'"/><a:stretch><a:fillRect/></a:stretch></p:blipFill>'
            .'<p:spPr>'.$this->xfrm($s).'<a:prstGeom prst="rect"><a:avLst/></a:prstGeom></p:spPr></p:pic>';
    }

    /** One line that never wraps, no inner margins, centred vertically on its box. */
    private function text(int $id, array $s): string
    {
        $font = $this->esc($s['font']);
        $run = '<a:rPr lang="es-MX" sz="'.max(100, (int) round($s['pt'] * 100)).'" b="'.($s['bold'] ? 1 : 0).'" dirty="0">'
            .'<a:solidFill><a:srgbClr val="'.strtoupper($s['color']).'"/></a:solidFill>'
            ."<a:latin typeface=\"{$font}\"/><a:cs typeface=\"{$font}\"/></a:rPr>";

        return '<p:sp><p:nvSpPr><p:cNvPr id="'.$id.'" name="'.$this->esc($s['name']).'"/><p:cNvSpPr txBox="1"/><p:nvPr/></p:nvSpPr>'
            .'<p:spPr>'.$this->xfrm($s).'<a:prstGeom prst="rect"><a:avLst/></a:prstGeom><a:noFill/></p:spPr>'
            .'<p:txBody><a:bodyPr wrap="none" lIns="0" tIns="0" rIns="0" bIns="0" anchor="ctr" rtlCol="0"><a:noAutofit/></a:bodyPr><a:lstStyle/>'
            .'<a:p><a:pPr algn="'.$s['align'].'"/><a:r>'.$run.'<a:t>'.$this->esc($s['text']).'</a:t></a:r>'
            .str_replace(['<a:rPr', '</a:rPr>'], ['<a:endParaRPr', '</a:endParaRPr>'], $run).'</a:p></p:txBody></p:sp>';
    }

    private function xfrm(array $s): string
    {
        return '<a:xfrm><a:off x="'.$this->emu($s['x']).'" y="'.$this->emu($s['y']).'"/>'
            .'<a:ext cx="'.$this->emu($s['w']).'" cy="'.$this->emu($s['h']).'"/></a:xfrm>';
    }

    private function contentTypes(): string
    {
        $over = [
            '/ppt/presentation.xml' => 'presentationml.presentation.main+xml',
            '/ppt/slideMasters/slideMaster1.xml' => 'presentationml.slideMaster+xml',
            '/ppt/slideLayouts/slideLayout1.xml' => 'presentationml.slideLayout+xml',
            '/ppt/theme/theme1.xml' => 'theme+xml',
            '/ppt/presProps.xml' => 'presentationml.presProps+xml',
            '/ppt/viewProps.xml' => 'presentationml.viewProps+xml',
            '/ppt/tableStyles.xml' => 'presentationml.tableStyles+xml',
            '/docProps/app.xml' => 'extended-properties+xml',
        ];
        for ($i = 1; $i <= count($this->slides); $i++) {
            $over["/ppt/slides/slide{$i}.xml"] = 'presentationml.slide+xml';
        }

        $xml = '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            .'<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            .'<Default Extension="xml" ContentType="application/xml"/>'
            .'<Default Extension="jpeg" ContentType="image/jpeg"/><Default Extension="png" ContentType="image/png"/>'
            .'<Override PartName="/docProps/core.xml" ContentType="application/vnd.openxmlformats-package.core-properties+xml"/>';
        foreach ($over as $part => $type) {
            $xml .= "<Override PartName=\"{$part}\" ContentType=\"application/vnd.openxmlformats-officedocument.{$type}\"/>";
        }

        return $this->xml($xml.'</Types>');
    }

    /** @param  list<array{0: string, 1: string}>  $rels  [type (short or full URI), target] as rId1, rId2… */
    private function rels(array $rels): string
    {
        $xml = '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">';
        foreach ($rels as $i => [$type, $target]) {
            $type = str_starts_with($type, 'http') ? $type : self::REL.$type;
            $xml .= '<Relationship Id="rId'.($i + 1)."\" Type=\"{$type}\" Target=\"{$target}\"/>";
        }

        return $this->xml($xml.'</Relationships>');
    }

    /** A plain Office theme: PowerPoint needs one, the cards don't use it. */
    private function theme(): string
    {
        $colors = ['dk1' => '000000', 'lt1' => 'FFFFFF', 'dk2' => '1F2937', 'lt2' => 'F3F4F6', 'accent1' => '2563EB', 'accent2' => 'F08A2C',
            'accent3' => '16A34A', 'accent4' => 'DC2626', 'accent5' => '7C3AED', 'accent6' => '0891B2', 'hlink' => '2563EB', 'folHlink' => '7C3AED'];
        $clr = '';
        foreach ($colors as $k => $v) {
            $clr .= "<a:{$k}><a:srgbClr val=\"{$v}\"/></a:{$k}>";
        }
        $font = '<a:latin typeface="Montserrat"/><a:ea typeface=""/><a:cs typeface=""/>';
        $fill = '<a:solidFill><a:schemeClr val="phClr"/></a:solidFill>';
        $line = '<a:ln w="9525"><a:solidFill><a:schemeClr val="phClr"/></a:solidFill></a:ln>';
        $effect = '<a:effectStyle><a:effectLst/></a:effectStyle>';

        return $this->xml('<a:theme xmlns:a="http://schemas.openxmlformats.org/drawingml/2006/main" name="TapFlower"><a:themeElements>'
            ."<a:clrScheme name=\"TapFlower\">{$clr}</a:clrScheme>"
            ."<a:fontScheme name=\"TapFlower\"><a:majorFont>{$font}</a:majorFont><a:minorFont>{$font}</a:minorFont></a:fontScheme>"
            .'<a:fmtScheme name="TapFlower">'
            ."<a:fillStyleLst>{$fill}{$fill}{$fill}</a:fillStyleLst>"
            ."<a:lnStyleLst>{$line}{$line}{$line}</a:lnStyleLst>"
            ."<a:effectStyleLst>{$effect}{$effect}{$effect}</a:effectStyleLst>"
            ."<a:bgFillStyleLst>{$fill}{$fill}{$fill}</a:bgFillStyleLst>"
            .'</a:fmtScheme></a:themeElements></a:theme>');
    }

    private function xml(string $body): string
    {
        return "<?xml version=\"1.0\" encoding=\"UTF-8\" standalone=\"yes\"?>\n".$body;
    }

    private function esc(string $s): string
    {
        return htmlspecialchars($s, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }

    private function emu(float $mm): int
    {
        return (int) round($mm * 36000);
    }
}
