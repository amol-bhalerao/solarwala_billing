declare module 'quill' {
    export interface Delta {
        ops?: Array<{
            insert?: string;
            delete?: number;
            retain?: number;
            attributes?: Record<string, any>;
        }>;
    }

    export default class Quill {
        constructor(selector: string | Element, options?: any);
        setContents(contents: Delta | string, source?: string): this;
        getContents(index?: number, length?: number): Delta;
        setSelection(index: number, length?: number, source?: string): this;
        getSelection(focus?: boolean): { index: number; length: number } | null;
        getText(index?: number, length?: number): string;
        getLength(): number;
        getModule(name: string): any;
        addModule(name: string, options: any): any;
        enable(enabled?: boolean): void;
        disable(): void;
        destroy(): void;
        on(eventName: string, handler: (...args: any[]) => void): this;
        off(eventName: string, handler: (...args: any[]) => void): this;
        once(eventName: string, handler: (...args: any[]) => void): this;
        update(source?: string): this;
        updateContents(changes: Delta | Record<string, any>, source?: string): this;
        setSelection(index: number, length: number, source: string): this;
    }
}
