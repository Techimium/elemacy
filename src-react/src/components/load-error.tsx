import { __ } from '@wordpress/i18n';
import { Button } from '@/components/ui/button';
import {
    Empty,
    EmptyContent,
    EmptyDescription,
    EmptyHeader,
    EmptyTitle,
} from '@/components/ui/empty';

interface LoadErrorProps {
    title: string;
    description: string;
    onRetry: () => void;
}

/** What a screen shows when its data could not be loaded, with a way to try again. */
export function LoadError({ title, description, onRetry }: LoadErrorProps) {
    return (
        <Empty role="alert">
            <EmptyHeader>
                <EmptyTitle>{title}</EmptyTitle>
                <EmptyDescription>{description}</EmptyDescription>
            </EmptyHeader>
            <EmptyContent>
                <Button className="cursor-pointer" onClick={onRetry}>
                    {__('Try again', 'elemacy')}
                </Button>
            </EmptyContent>
        </Empty>
    );
}
