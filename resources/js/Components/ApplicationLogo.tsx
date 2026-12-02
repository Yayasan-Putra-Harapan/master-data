import { ImgHTMLAttributes } from 'react';
import { cn } from '@/lib/utils';

export default function ApplicationLogo({
    className,
    alt = 'Logo Yayasan Putra Harapan',
    ...props
}: ImgHTMLAttributes<HTMLImageElement>) {
    return (
        <img
            src="/logo-yayasan.jpg"
            alt={alt}
            className={cn('object-contain', className)}
            {...props}
        />
    );
}
