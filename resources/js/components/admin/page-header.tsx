type PageHeaderProps = {
    title: string;
    description?: string;
};

export default function PageHeader({ title, description }: PageHeaderProps) {
    return (
        <div className="mb-6">
            <h2 className="text-2xl font-semibold tracking-tight">{title}</h2>
            {description ? <p className="mt-1 text-sm text-muted-foreground">{description}</p> : null}
        </div>
    );
}
