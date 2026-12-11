import json,subprocess,os,io,re,unicodedata
from concurrent.futures import ThreadPoolExecutor
from PIL import Image, ImageDraw
man=json.load(open('/home/claude/eshop-4k/prace/giro/fotky_manifest.json'))
out='/home/claude/eshop-4k/prace/giro/webp'; outg='/home/claude/eshop-4k/prace/giro/galerie_oprava'
def slug(s):
    s=unicodedata.normalize('NFKD',s).encode('ascii','ignore').decode().lower()
    return re.sub(r'[^a-z0-9]+','-',s).strip('-')
def load(url):
    data=subprocess.run(['curl','-s','-A','Mozilla/5.0',url],capture_output=True).stdout
    im=Image.open(io.BytesIO(data)).convert('RGBA')
    bg=Image.new('RGB',im.size,'white'); bg.paste(im,mask=im.split()[3])
    seda=False
    c=bg.getpixel((2,2))
    if sum(c)/3<250:   # sede pozadi -> vybilit od rohu
        seda=True
        for pt in [(0,0),(bg.width-1,0),(0,bg.height-1),(bg.width-1,bg.height-1)]:
            ImageDraw.floodfill(bg,pt,(255,255,255),thresh=22)
    return bg,seda
def fit43(bg):
    gray=bg.convert('L').point(lambda v: 255 if v<244 else 0)
    x0,y0,x1,y1=gray.getbbox() or (0,0,bg.width,bg.height)
    w=x1-x0; h=y1-y0; cx=(x0+x1)/2; cy=(y0+y1)/2
    W=max(w*1.10, h*1.10*4/3); H=W*3/4
    left=int(round(cx-W/2)); top=int(round(cy-H/2))
    canvas=Image.new('RGB',(int(W),int(H)),'white'); canvas.paste(bg,(-left,-top))
    return canvas.resize((900,675),Image.LANCZOS)
def proc(g):
    res=[]; seda=False; gal=[]
    for i,f in enumerate(g['fotky']):
        if i>=3 and not seda: break
        bg,s=load(f['url']); seda=seda or s
        if i<3:
            name=f"g26p-giro-{slug(g['model']+' '+g['barva'])}-{i+1}.webp"
            fit43(bg).save(os.path.join(out,name),'WEBP',quality=82); res.append(name)
        if seda:
            gname=f"g26b-giro-{slug(g['model']+' '+g['barva'])}-{i+1}-g.jpg"
            bg.save(os.path.join(outg,gname),'JPEG',quality=88); gal.append(gname)
    if seda:  # dopocitat galerii i pro prvni obrazky
        gal=[]
        for i,f in enumerate(g['fotky']):
            bg,_=load(f['url']); gname=f"g26b-giro-{slug(g['model']+' '+g['barva'])}-{i+1}-g.jpg"; bg.save(os.path.join(outg,gname),'JPEG',quality=88); gal.append(gname)
    return (g['model'],g['barva'],res,gal)
with ThreadPoolExecutor(10) as ex: r=list(ex.map(proc,man))
json.dump({f"{a}|{b}":{'popis':c,'galerie_oprava':d} for a,b,c,d in r},open('/home/claude/eshop-4k/prace/giro/webp_mapa.json','w'),ensure_ascii=False,indent=0)
print('skupin',len(r),'webp',len(os.listdir(out)),'sede pozadi:',[f"{a}|{b}" for a,b,c,d in r if d])
