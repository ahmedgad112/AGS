export type Appearance = 'light' | 'dark' | 'system';
export type ResolvedAppearance = 'light' | 'dark';

export type AppVariant = 'header' | 'sidebar';

export type FlashToast = {
    type: 'success' | 'info' | 'warning' | 'error';
    message: string;
};

export type Paginated<T> = {
    data: T[];
    from: number | null;
    to: number | null;
    total: number;
    per_page: number;
    prev_page_url: string | null;
    next_page_url: string | null;
};

export type ServiceCard = {
    id: number;
    name: string;
    summary: string | null;
    icon: string | null;
    image: string | null;
    url: string;
};

export type ProjectCard = {
    title: string;
    summary: string | null;
    category: string | null;
    image: string | null;
    technologies: string[];
    url: string;
};

export type SectionContent = {
    key: string;
    title: string | null;
    body: string | null;
    items: string[];
};

export type SiteChrome = {
    menu: { title: string; url: string }[];
    footer: { title: string; url: string }[];
    contact: Record<
        'email' | 'phone' | 'whatsapp' | 'address' | 'hours',
        string | null
    >;
    social: Record<string, string>;
};
