import { Button } from '@/shared/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/shared/components/ui/dialog';
import { ArrowDown, Check, CheckCircle2, ShieldAlert } from 'lucide-react';
import React, { useEffect, useRef, useState } from 'react';
import rawTermsData from '../../../../data/terms-and-conditions.json';

interface TermsBullet {
    label: string;
    text: string;
}

interface TermsSection {
    number: number;
    id: string;
    title: string;
    paragraphs: string[];
    bullets?: TermsBullet[];
    warning?: {
        label: string;
        text: string;
    };
    callout?: {
        heading: string;
        items: string[];
    };
    rights?: {
        intro: string;
        items: Array<{
            title: string;
            description: string;
        }>;
    };
}

interface TermsDocument {
    title: string;
    authority: string;
    subtitle: string;
    last_updated: string;
    preamble: {
        heading: string;
        body: string;
    };
    sections: TermsSection[];
    contact: {
        heading: string;
        address: string;
        email: string;
        phone: string;
        hours: string;
    };
}

const termsData = rawTermsData as TermsDocument;

type Props = {
    open: boolean;
    onOpenChange: (open: boolean) => void;
    onAccept?: () => void;
    hasRead?: boolean;
    readOnly?: boolean;
    initialSectionId?: string | null;
};

export function TermsAndPrivacyModal({
    open,
    onOpenChange,
    onAccept,
    hasRead = false,
    readOnly = false,
    initialSectionId = null,
}: Props) {
    const [userScrolledToBottom, setUserScrolledToBottom] = useState(false);
    const scrollContainerRef = useRef<HTMLDivElement>(null);
    const hasScrolledToBottom = readOnly || hasRead || userScrolledToBottom;

    useEffect(() => {
        if (!open) {
            return;
        }

        const timer = setTimeout(() => {
            const container = scrollContainerRef.current;

            if (!container) {
                return;
            }

            if (initialSectionId) {
                const targetEl = container.querySelector<HTMLElement>(
                    `[data-section-id="${initialSectionId}"]`,
                );

                if (targetEl) {
                    targetEl.scrollIntoView({
                        behavior: 'smooth',
                        block: 'start',
                    });
                }
            } else {
                container.scrollTop = 0;
            }

            if (!readOnly && !hasRead) {
                const { scrollHeight, clientHeight } = container;

                if (scrollHeight <= clientHeight + 10) {
                    setUserScrolledToBottom(true);
                }
            }
        }, 100);

        return () => clearTimeout(timer);
    }, [open, hasRead, readOnly, initialSectionId]);

    const handleScroll = (e: React.UIEvent<HTMLDivElement>) => {
        if (readOnly) {
            return;
        }

        const { scrollTop, scrollHeight, clientHeight } = e.currentTarget;
        const maxScroll = scrollHeight - clientHeight;
        const currentPercent =
            maxScroll > 0
                ? Math.min(100, Math.round((scrollTop / maxScroll) * 100))
                : 100;

        if (
            scrollTop + clientHeight >= scrollHeight - 25 ||
            currentPercent >= 98
        ) {
            setUserScrolledToBottom(true);
        }
    };

    const handleAcceptAndClose = () => {
        onAccept?.();
        onOpenChange(false);
    };

    return (
        <Dialog open={open} onOpenChange={onOpenChange}>
            <DialogContent className="flex max-h-[90vh] w-[95vw] flex-col overflow-hidden rounded-none border-border bg-background p-6 shadow-2xl sm:max-w-4xl lg:max-w-5xl xl:max-w-6xl">
                {/* Header Section */}
                <DialogHeader className="shrink-0 space-y-2 text-left">
                    <div className="flex items-center gap-3">
                        <img
                            src="/lallana-seal.png"
                            alt="Barangay Lallana Seal"
                            className="size-10 object-contain drop-shadow"
                        />
                        <div>
                            <div className="flex items-center gap-2">
                                <span className="text-[10px] font-extrabold tracking-widest text-violet-700 uppercase dark:text-violet-400">
                                    {termsData.authority}
                                </span>
                            </div>
                            <DialogTitle className="text-lg font-extrabold tracking-tight sm:text-xl">
                                {termsData.title}
                            </DialogTitle>
                        </div>
                    </div>
                    <DialogDescription className="text-xs text-muted-foreground">
                        {termsData.subtitle} • Last updated:{' '}
                        {termsData.last_updated}
                    </DialogDescription>
                </DialogHeader>

                {/* Progress / Status Banner (Registration Mode Only) */}
                {!readOnly && (
                    <div className="shrink-0 pt-1">
                        {!hasScrolledToBottom ? (
                            <div className="flex items-center justify-between gap-3 border border-amber-500/30 bg-amber-500/10 px-3.5 py-2.5 text-xs text-amber-900 dark:text-amber-200">
                                <div className="flex items-center gap-2.5">
                                    <ArrowDown className="size-4 shrink-0 text-amber-600 dark:text-amber-400" />
                                    <span>
                                        <strong className="font-semibold">
                                            Reading required:
                                        </strong>{' '}
                                        Please scroll completely to the bottom
                                        of the document to read and acknowledge
                                        the Terms and Conditions and Privacy
                                        Policy.
                                    </span>
                                </div>
                            </div>
                        ) : (
                            <div className="flex items-center justify-between gap-3 border border-emerald-500/30 bg-emerald-500/10 px-3.5 py-2.5 text-xs text-emerald-900 dark:text-emerald-200">
                                <div className="flex items-center gap-2.5">
                                    <CheckCircle2 className="size-4 shrink-0 text-emerald-600 dark:text-emerald-400" />
                                    <span>
                                        <strong className="font-semibold">
                                            Document completed:
                                        </strong>{' '}
                                        You have read the full document. You may
                                        now accept the terms and proceed with
                                        registration.
                                    </span>
                                </div>
                            </div>
                        )}
                    </div>
                )}

                {/* Scrollable Document Container */}
                <div
                    ref={scrollContainerRef}
                    onScroll={handleScroll}
                    className="flex-1 space-y-6 overflow-y-auto rounded-none border border-border bg-muted/15 p-4 text-xs leading-relaxed text-foreground/90 focus:outline-none sm:p-6 sm:text-sm"
                    tabIndex={0}
                    aria-label="Terms and Conditions and Privacy Policy full text"
                >
                    {/* Civic Preamble */}
                    <div className="border-b border-border/80 pb-4 text-xs text-muted-foreground">
                        <p className="font-medium tracking-wider text-foreground uppercase">
                            {termsData.preamble.heading}
                        </p>
                        <p className="mt-1">{termsData.preamble.body}</p>
                    </div>

                    {/* Dynamic Sections from resources/data/terms-and-conditions.json */}
                    {termsData.sections.map((section) => (
                        <section
                            key={section.id}
                            data-section-id={section.id}
                            className="space-y-2.5"
                        >
                            <h3 className="flex items-center gap-2 font-bold text-foreground">
                                <span className="flex size-5 shrink-0 items-center justify-center rounded-none bg-violet-600 text-[10px] font-bold text-white">
                                    {section.number}
                                </span>
                                {section.title}
                            </h3>

                            {section.paragraphs.map((paragraph, idx) => (
                                <p
                                    key={`${section.id}-p-${idx}`}
                                    className="text-muted-foreground"
                                >
                                    {paragraph}
                                </p>
                            ))}

                            {section.bullets && section.bullets.length > 0 && (
                                <ul className="list-disc space-y-1.5 pl-5 text-muted-foreground">
                                    {section.bullets.map((bullet, idx) => (
                                        <li key={`${section.id}-b-${idx}`}>
                                            <strong className="text-foreground">
                                                {bullet.label}:
                                            </strong>{' '}
                                            {bullet.text}
                                        </li>
                                    ))}
                                </ul>
                            )}

                            {section.callout && (
                                <div className="space-y-2 rounded-none border border-border/80 bg-background/50 p-3.5">
                                    <h4 className="text-xs font-semibold tracking-wider text-foreground uppercase">
                                        {section.callout.heading}
                                    </h4>
                                    <ul className="list-disc space-y-1 pl-5 text-xs text-muted-foreground">
                                        {section.callout.items.map(
                                            (item, idx) => (
                                                <li
                                                    key={`${section.id}-c-${idx}`}
                                                >
                                                    {item}
                                                </li>
                                            ),
                                        )}
                                    </ul>
                                </div>
                            )}

                            {section.rights && (
                                <div className="space-y-2 pt-1">
                                    <p className="text-muted-foreground">
                                        {section.rights.intro}
                                    </p>
                                    <div className="grid grid-cols-1 gap-2.5 sm:grid-cols-2">
                                        {section.rights.items.map(
                                            (right, idx) => (
                                                <div
                                                    key={`${section.id}-r-${idx}`}
                                                    className="rounded-none border border-border p-2.5"
                                                >
                                                    <span className="block text-xs font-semibold text-foreground">
                                                        {right.title}
                                                    </span>
                                                    <span className="text-[11px] text-muted-foreground">
                                                        {right.description}
                                                    </span>
                                                </div>
                                            ),
                                        )}
                                    </div>
                                </div>
                            )}

                            {section.warning && (
                                <div className="flex items-start gap-2.5 rounded-none border border-rose-500/30 bg-rose-500/5 p-3 text-rose-950 dark:text-rose-200">
                                    <ShieldAlert className="mt-0.5 size-4 shrink-0 text-rose-600" />
                                    <div className="text-xs">
                                        <strong className="font-bold">
                                            {section.warning.label}:
                                        </strong>{' '}
                                        {section.warning.text}
                                    </div>
                                </div>
                            )}
                        </section>
                    ))}

                    {/* Official Contact & Inquiries Desk */}
                    <section className="space-y-2 border-t border-border/80 pt-4">
                        <h3 className="text-xs font-bold tracking-wider text-foreground uppercase">
                            Inquiries & Data Privacy Concerns
                        </h3>
                        <div className="rounded-none border border-border bg-card p-3 text-xs text-muted-foreground">
                            <p className="font-semibold text-foreground">
                                {termsData.contact.heading}
                            </p>
                            <p>{termsData.contact.address}</p>
                            <p>Email: {termsData.contact.email}</p>
                            <p>Hotline / Mobile: {termsData.contact.phone}</p>
                            <p>
                                Official Public Hours: {termsData.contact.hours}
                            </p>
                        </div>
                    </section>
                </div>

                {/* Footer Section */}
                <DialogFooter className="flex shrink-0 flex-col-reverse gap-3 border-t border-border pt-4 sm:flex-row sm:items-center sm:justify-between">
                    <Button
                        type="button"
                        variant="outline"
                        onClick={() => onOpenChange(false)}
                        className="rounded-none text-xs shadow-none"
                    >
                        Close
                    </Button>

                    {!readOnly && onAccept && (
                        <div className="flex items-center gap-2">
                            <Button
                                type="button"
                                disabled={!hasScrolledToBottom}
                                onClick={
                                    hasScrolledToBottom
                                        ? handleAcceptAndClose
                                        : undefined
                                }
                                className={`gap-1.5 rounded-none text-xs shadow-none ${
                                    !hasScrolledToBottom
                                        ? 'cursor-not-allowed bg-muted text-muted-foreground'
                                        : 'bg-emerald-600 font-semibold text-white hover:bg-emerald-700 active:bg-emerald-800'
                                }`}
                            >
                                {hasScrolledToBottom && (
                                    <Check className="size-4" />
                                )}
                                <span>I have read & agree to terms</span>
                            </Button>
                        </div>
                    )}
                </DialogFooter>
            </DialogContent>
        </Dialog>
    );
}
