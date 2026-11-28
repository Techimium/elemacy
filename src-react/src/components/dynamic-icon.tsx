import {
    FileCog,
    HelpCircle,
    GalleryHorizontal,
    GalleryHorizontalEnd,
    Image as ImageIcon,
    Layers,
    LayoutGrid,
    LayoutPanelTop,
    LayoutTemplate,
    List,
    Menu,
    MessageCircle,
    Plug,
    Rows3,
    Search,
    type LucideIcon,
} from 'lucide-react';

interface DynamicIconProps {
    name: string;
    className?: string;
}

// Only icons that the server can name are bundled. A new server-side icon name must be added here.
const ICONS: Record<string, LucideIcon> = {
    'file-cog': FileCog,
    'gallery-horizontal': GalleryHorizontal,
    'gallery-horizontal-end': GalleryHorizontalEnd,
    'image': ImageIcon,
    'layers': Layers,
    'layout-grid': LayoutGrid,
    'layout-panel-top': LayoutPanelTop,
    'layout-template': LayoutTemplate,
    'list': List,
    'menu': Menu,
    'message-circle': MessageCircle,
    'plug': Plug,
    'rows-3': Rows3,
    'search': Search,
};

// Lookup ignores case and hyphens, so 'file-cog' and 'FileCog' resolve to the same icon.
const ICONS_BY_KEY = new Map<string, LucideIcon>(
    Object.entries(ICONS).map(([name, icon]): [string, LucideIcon] => [name.replace(/-/g, '').toLowerCase(), icon])
);

const FALLBACK_ICON: LucideIcon = HelpCircle;

function DynamicIcon({ name, className }: DynamicIconProps) {
    const IconComponent = ICONS_BY_KEY.get(name.replace(/-/g, '').toLowerCase()) ?? FALLBACK_ICON;

    return (
        <IconComponent className={className || "h-8 w-8 text-gray-500"} />
    );
}

export default DynamicIcon;
