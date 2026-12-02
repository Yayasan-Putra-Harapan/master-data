import { FileSpreadsheet } from 'lucide-react';
import { ChangeEvent, useEffect, useId, useRef } from 'react';

interface CsvFileDropzoneProps {
    file: File | null;
    onFileChange: (file: File | null) => void;
    error?: string;
}

export default function CsvFileDropzone({
    file,
    onFileChange,
    error,
}: CsvFileDropzoneProps) {
    const inputId = useId();
    const inputRef = useRef<HTMLInputElement>(null);

    useEffect(() => {
        if (!file && inputRef.current) {
            inputRef.current.value = '';
        }
    }, [file]);

    const handleChange = (e: ChangeEvent<HTMLInputElement>) => {
        onFileChange(e.target.files?.[0] || null);
    };

    return (
        <div className="rounded-lg border border-dashed p-5 flex flex-col items-center justify-center text-center gap-2.5">
            <FileSpreadsheet className="h-8 w-8 text-muted-foreground" />
            <div className="text-xs text-muted-foreground">
                Format berkas harus berupa <span className="font-semibold text-foreground">.CSV</span>
            </div>
            <div className="flex flex-col items-center justify-center gap-1.5 w-full">
                <label
                    htmlFor={inputId}
                    className="inline-flex items-center justify-center rounded-md bg-primary px-3.5 py-1.5 text-xs font-semibold text-primary-foreground shadow-sm hover:bg-primary/90 transition-colors cursor-pointer"
                >
                    Pilih Berkas CSV
                </label>
                <span
                    className="text-xs text-muted-foreground max-w-full truncate px-2"
                    title={file?.name}
                >
                    {file ? file.name : 'Belum ada berkas dipilih'}
                </span>
                <input
                    ref={inputRef}
                    id={inputId}
                    type="file"
                    accept=".csv,text/csv"
                    onChange={handleChange}
                    className="sr-only"
                />
            </div>
            {error && <p className="text-xs text-destructive">{error}</p>}
        </div>
    );
}
