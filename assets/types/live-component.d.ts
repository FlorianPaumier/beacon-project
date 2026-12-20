declare module '@symfony/ux-live-component' {
    type BeforeRender = (html: string, backend: { response: Response }) => void;

    export function getComponent(element: Element): Promise<{
        set(model: string, value: unknown, render?: boolean): Promise<unknown>;
        on(hook: 'render:started', callback: BeforeRender): void;
        off(hook: 'render:started', callback: BeforeRender): void;
    }>;
}
