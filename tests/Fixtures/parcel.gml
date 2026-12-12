<?xml version="1.0" encoding="UTF-8"?>

<wfs:FeatureCollection
    xmlns:wfs="http://www.opengis.net/wfs/2.0"
    xmlns:cp="http://inspire.ec.europa.eu/schemas/cp/4.0"
    xmlns:gml="http://www.opengis.net/gml/3.2"
    xmlns:xlink="http://www.w3.org/1999/xlink">

    <wfs:member>
        <cp:CadastralParcel gml:id="CP.123456">

            <cp:label>1171</cp:label>

            <cp:areaValue uom="m2">13077</cp:areaValue>

            <cp:nationalCadastralReference>
                659541-1171
            </cp:nationalCadastralReference>

            <cp:administrativeUnit xlink:title="Jičín"/>

            <cp:zoning xlink:title="Jičín"/>

            <cp:geometry>
                <gml:Polygon
                    gml:id="polygon.1"
                    srsName="urn:ogc:def:crs:EPSG::4326"
                    srsDimension="2">

                    <gml:exterior>
                        <gml:LinearRing>
                            <gml:posList>
                                0 0
                                0 10
                                10 10
                                10 0
                                0 0
                            </gml:posList>
                        </gml:LinearRing>
                    </gml:exterior>

                    <gml:interior>
                        <gml:LinearRing>
                            <gml:posList>
                                4 4
                                4 6
                                6 6
                                6 4
                                4 4
                            </gml:posList>
                        </gml:LinearRing>
                    </gml:interior>

                </gml:Polygon>
            </cp:geometry>

        </cp:CadastralParcel>
    </wfs:member>

</wfs:FeatureCollection>