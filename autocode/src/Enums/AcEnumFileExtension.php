<?php

namespace Autocode\Enums;

enum AcEnumFileExtension: string {
    case Aac = 'AAC';
    case Aaf = 'AAF';
    case Aca = 'ACA';
    case Accdb = 'ACCDB';
    case Accde = 'ACCDE';
    case Accdt = 'ACCDT';
    case Acx = 'ACX';
    case Adt = 'ADT';
    case Adts = 'ADTS';
    case Afm = 'AFM';
    case Ai = 'AI';
    case Aif = 'AIF';
    case Aifc = 'AIFC';
    case Aiff = 'AIFF';
    case Application = 'APPLICATION';
    case Art = 'ART';
    case Asd = 'ASD';
    case Asf = 'ASF';
    case Asi = 'ASI';
    case Asm = 'ASM';
    case Asr = 'ASR';
    case Asx = 'ASX';
    case Atom = 'ATOM';
    case Au = 'AU';
    case Avi = 'AVI';
    case Axs = 'AXS';
    case Bas = 'BAS';
    case Bcpios = 'BCPIO';
    case Bin = 'BIN';
    case Bmp = 'BMP';
    case C = 'C';
    case Cab = 'CAB';
    case Calx = 'CALX';
    case Cat = 'CAT';
    case Cdf = 'CDF';
    case Chm = 'CHM';
    case Clp = 'CLP';
    case Cmx = 'CMX';
    case Cnf = 'CNF';
    case Cod = 'COD';
    case Cpio = 'CPIO';
    case Cpp = 'CPP';
    case Crd = 'CRD';
    case Crl = 'CRL';
    case Crt = 'CRT';
    case Csh = 'CSH';
    case Css = 'CSS';
    case Csv = 'CSV';
    case Cur = 'CUR';
    case Dcr = 'DCR';
    case Deploy = 'DEPLOY';
    case Der = 'DER';
    case Dib = 'DIB';
    case Dir = 'DIR';
    case Disco = 'DISCO';
    case Dll = 'DLL';
    case Dllconfig = 'DLLCONFIG';
    case Dlm = 'DLM';
    case Doc = 'DOC';
    case Docm = 'DOCM';
    case Docx = 'DOCX';
    case Dot = 'DOT';
    case Dotm = 'DOTM';
    case Dotx = 'DOTX';
    case Dsp = 'DSP';
    case Dtd = 'DTD';
    case Dvi = 'DVI';
    case DvrMs = 'DVR_MS';
    case Dwf = 'DWF';
    case Dwp = 'DWP';
    case Dxr = 'DXR';
    case Eml = 'EML';
    case Emz = 'EMZ';
    case Eot = 'EOT';
    case Eps = 'EPS';
    case Etx = 'ETX';
    case Evy = 'EVY';
    case Exe = 'EXE';
    case Execonfig = 'EXECONFIG';
    case F90 = 'F90';
    case Fbx = 'FBX';
    case Fdf = 'FDF';
    case Fif = 'FIF';
    case Fla = 'FLA';
    case Flac = 'FLAC';
    case Flf = 'FLF';
    case Flr = 'FLR';
    case Flv = 'FLV';
    case Fox = 'FOX';
    case Fpx = 'FPX';
    case Fst = 'FST';
    case Ftl = 'FTL';
    case Ftn = 'FTN';
    case Gbx = 'GBX';
    case Gdb = 'GDB';
    case Gds = 'GDS';
    case Gif = 'GIF';
    case Git = 'GIT';
    case Gpx = 'GPX';
    case Gsi = 'GSI';
    case Gtar = 'GTAR';
    case Gz = 'GZ';
    case H = 'H';
    case Har = 'HAR';
    case Hbm = 'HBM';
    case Hdd = 'HDD';
    case Hdf = 'HDF';
    case Html = 'HTML';
    case Ico = 'ICO';
    case Ics = 'ICS';
    case Idml = 'IDML';
    case Ief = 'IEF';
    case Ini = 'INI';
    case Iso = 'ISO';
    case Jar = 'JAR';
    case Java = 'JAVA';
    case Jpeg = 'JPEG';
    case Jpg = 'JPG';
    case Js = 'JS';
    case Json = 'JSON';
    case Jsx = 'JSX';
    case Log = 'LOG';
    case Lua = 'LUA';
    case Md = 'MD';
    case Mht = 'MHT';
    case Mkv = 'MKV';
    case Mp3 = 'MP3';
    case Mp4 = 'MP4';
    case Pdf = 'PDF';
    case Php = 'PHP';
    case Png = 'PNG';
    case Pptx = 'PPTX';
    case Rar = 'RAR';
    case Sql = 'SQL';
    case Svg = 'SVG';
    case Tar = 'TAR';
    case Txt = 'TXT';
    case Xlsx = 'XLSX';
    case Xml = 'XML';
    case Zip = 'ZIP';
    case SevenZ = '7Z';
    case ThreeGp = '3GP';

    public static function fromValue(string $value): ?self
    {
        return self::tryFrom($value);
    }

    public function equals(string $other): bool
    {
        return $this->value === $other;
    }

    public function toJson(): string
    {
        return $this->value;
    }
}
