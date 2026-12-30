// Ref callback that mirrors an element's height into a CSS variable on <html>,
// so sidebars, menus and scroll targets can sit below a pinned header.
export default function publishHeight(variable) {
    return element => {
        const root = document.documentElement;
        const publish = () => root.style.setProperty(variable, `${element.offsetHeight}px`);
        publish();
        const observer = new ResizeObserver(publish);
        observer.observe(element);
        return () => {
            observer.disconnect();
            root.style.removeProperty(variable);
        };
    };
}
