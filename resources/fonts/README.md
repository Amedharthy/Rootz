# Fonts

`Satoshi-Variable.woff2` — the ROOTZ brand typeface (brand guidelines, section 04).

Downloaded from [Fontshare](https://www.fontshare.com/fonts/satoshi), the Indian
Type Foundry's official distribution. Licensed under the ITF Free Font License,
a copy of which sits beside it in `LICENSE-Satoshi.txt`.

One variable file covers the whole 300–900 range at 41.6 KB, which is less than
half the weight of the four static cuts it replaces.

## Two constraints worth knowing before you touch this

**Do not subset it.** §02 forbids subsetting, format conversion and any other
modification of the font file. Build tooling that "optimises" webfonts by
stripping unused glyphs would put the project in breach, so the file ships
whole. 41.6 KB is a fair price for staying inside the licence.

**The font is committed because this repository is private.** §02 also forbids
redistributing the font — including via publicly accessible servers. Vendoring
it here is fine while the repo stays private, since that is not distribution to
third parties.

> If this repository is ever made public, that stops being true. Remove the
> `.woff2` from version control, add it to `.gitignore`, and fetch it at deploy
> time instead. Anyone who needs it locally can download their own copy from
> Fontshare and is independently bound by the licence.
