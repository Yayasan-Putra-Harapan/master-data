import { LucideIcon } from 'lucide-react';
import { Card, CardContent, CardHeader, CardTitle } from '@/Components/ui/card';
import { Badge } from '@/Components/ui/badge';
import { cn } from '@/lib/utils';

interface BiKpiCardProps {
    title: string;
    value: string | number;
    description?: string;
    icon: LucideIcon;
    badgeText?: string;
    badgeClassName?: string;
    className?: string;
}

export default function BiKpiCard({
    title,
    value,
    description,
    icon: Icon,
    badgeText,
    badgeClassName,
    className,
}: BiKpiCardProps) {
    return (
        <Card className={cn('shadow-xs gap-2 py-4', className)}>
            <CardHeader className="flex flex-row items-center justify-between space-y-0 pb-1">
                <CardTitle className="text-xs font-medium text-muted-foreground">
                    {title}
                </CardTitle>
                <div className="flex h-8 w-8 items-center justify-center rounded-lg bg-muted">
                    <Icon className="h-4 w-4 text-foreground" />
                </div>
            </CardHeader>
            <CardContent className="space-y-1">
                <div className="flex items-baseline justify-between gap-2">
                    <div className="text-2xl font-bold tracking-tight text-foreground">
                        {value}
                    </div>
                    {badgeText && (
                        <Badge variant="outline" className={badgeClassName}>
                            {badgeText}
                        </Badge>
                    )}
                </div>
                {description && (
                    <p className="text-xs text-muted-foreground">{description}</p>
                )}
            </CardContent>
        </Card>
    );
}
