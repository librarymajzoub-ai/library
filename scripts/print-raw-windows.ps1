param(
    [Parameter(Mandatory = $true)]
    [string]$PrinterName,

    [Parameter(Mandatory = $true)]
    [string]$PayloadPath,

    [string]$DocumentName = "Laravel Raw Print"
)

Set-StrictMode -Version Latest
$ErrorActionPreference = "Stop"

if (-not (Test-Path -LiteralPath $PayloadPath)) {
    throw "Payload file was not found: $PayloadPath"
}

$source = @"
using System;
using System.ComponentModel;
using System.Runtime.InteropServices;

public static class RawPrinterHelper
{
    [StructLayout(LayoutKind.Sequential, CharSet = CharSet.Ansi)]
    public class DOCINFOA
    {
        [MarshalAs(UnmanagedType.LPStr)]
        public string pDocName;
        [MarshalAs(UnmanagedType.LPStr)]
        public string pOutputFile;
        [MarshalAs(UnmanagedType.LPStr)]
        public string pDataType;
    }

    [DllImport("winspool.Drv", EntryPoint = "OpenPrinterA", SetLastError = true, CharSet = CharSet.Ansi, ExactSpelling = true)]
    public static extern bool OpenPrinter(string szPrinter, out IntPtr hPrinter, IntPtr pd);

    [DllImport("winspool.Drv", EntryPoint = "ClosePrinter", SetLastError = true, ExactSpelling = true)]
    public static extern bool ClosePrinter(IntPtr hPrinter);

    [DllImport("winspool.Drv", EntryPoint = "StartDocPrinterA", SetLastError = true, CharSet = CharSet.Ansi, ExactSpelling = true)]
    public static extern bool StartDocPrinter(IntPtr hPrinter, int level, [In, MarshalAs(UnmanagedType.LPStruct)] DOCINFOA di);

    [DllImport("winspool.Drv", EntryPoint = "EndDocPrinter", SetLastError = true, ExactSpelling = true)]
    public static extern bool EndDocPrinter(IntPtr hPrinter);

    [DllImport("winspool.Drv", EntryPoint = "StartPagePrinter", SetLastError = true, ExactSpelling = true)]
    public static extern bool StartPagePrinter(IntPtr hPrinter);

    [DllImport("winspool.Drv", EntryPoint = "EndPagePrinter", SetLastError = true, ExactSpelling = true)]
    public static extern bool EndPagePrinter(IntPtr hPrinter);

    [DllImport("winspool.Drv", EntryPoint = "WritePrinter", SetLastError = true, ExactSpelling = true)]
    public static extern bool WritePrinter(IntPtr hPrinter, IntPtr pBytes, int dwCount, out int dwWritten);

    public static bool SendBytes(string printerName, byte[] bytes, string documentName, out string error)
    {
        error = "";
        IntPtr hPrinter;

        if (!OpenPrinter(printerName, out hPrinter, IntPtr.Zero)) {
            error = new Win32Exception(Marshal.GetLastWin32Error()).Message;
            return false;
        }

        IntPtr unmanagedBytes = IntPtr.Zero;

        try {
            DOCINFOA docInfo = new DOCINFOA();
            docInfo.pDocName = documentName;
            docInfo.pDataType = "RAW";

            if (!StartDocPrinter(hPrinter, 1, docInfo)) {
                error = new Win32Exception(Marshal.GetLastWin32Error()).Message;
                return false;
            }

            if (!StartPagePrinter(hPrinter)) {
                error = new Win32Exception(Marshal.GetLastWin32Error()).Message;
                EndDocPrinter(hPrinter);
                return false;
            }

            unmanagedBytes = Marshal.AllocCoTaskMem(bytes.Length);
            Marshal.Copy(bytes, 0, unmanagedBytes, bytes.Length);

            int written;
            bool ok = WritePrinter(hPrinter, unmanagedBytes, bytes.Length, out written);

            EndPagePrinter(hPrinter);
            EndDocPrinter(hPrinter);

            if (!ok || written != bytes.Length) {
                error = new Win32Exception(Marshal.GetLastWin32Error()).Message;
                return false;
            }

            return true;
        } finally {
            if (unmanagedBytes != IntPtr.Zero) {
                Marshal.FreeCoTaskMem(unmanagedBytes);
            }

            ClosePrinter(hPrinter);
        }
    }
}
"@

Add-Type -TypeDefinition $source

$bytes = [System.IO.File]::ReadAllBytes((Resolve-Path -LiteralPath $PayloadPath).Path)
$errorMessage = ""
$ok = [RawPrinterHelper]::SendBytes($PrinterName, $bytes, $DocumentName, [ref]$errorMessage)

if (-not $ok) {
    Write-Error "Raw print failed for '$PrinterName': $errorMessage"
    exit 1
}
